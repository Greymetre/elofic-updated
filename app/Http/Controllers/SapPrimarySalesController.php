<?php

namespace App\Http\Controllers;

use App\Exports\SapPrimarySalesExport;
use App\Exports\SapPrimarySalesTemplate;
use App\Imports\SapPrimarySalesImport;
use App\Models\SapPrimarySale;
use DataTables;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/** Sales Management → Primary Sales (SAP billing export). */
class SapPrimarySalesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        abort_if(Gate::denies('primary_sales_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = $this->filtered($request);

            $t = $this->filtered($request)->selectRaw(
                'COUNT(DISTINCT commercial_invoice_no) as invoices, COALESCE(SUM(quantity),0) as qty,
                 COALESCE(SUM(basic_value),0) as basic, COALESCE(SUM(net_value),0) as net,
                 COALESCE(SUM(value_after_discount),0) as after_discount'
            )->first();
            $totals = [
                'invoices' => (int) $t->invoices,
                'qty' => (float) $t->qty,
                'basic' => number_format((float) $t->basic, 2),
                'net' => number_format((float) $t->net, 2),
                'after_discount' => number_format((float) $t->after_discount, 2),
            ];

            return Datatables::of($query)
                ->addColumn('line_id', fn ($r) => $r->line_id)
                ->orderColumn('line_id', 'id $1')
                ->editColumn('posting_date', fn ($r) => optional($r->posting_date)->format('d-m-Y'))
                ->editColumn('quantity', fn ($r) => rtrim(rtrim(number_format((float) $r->quantity, 3, '.', ''), '0'), '.'))
                ->editColumn('basic_value', fn ($r) => number_format((float) $r->basic_value, 2))
                ->editColumn('trade_dis_value', fn ($r) => number_format((float) $r->trade_dis_value, 2))
                ->editColumn('trade_dis_manual', fn ($r) => number_format((float) $r->trade_dis_manual, 2))
                ->editColumn('net_value', fn ($r) => number_format((float) $r->net_value, 2))
                ->editColumn('value_after_discount', fn ($r) => number_format((float) $r->value_after_discount, 2))
                ->with('totals', $totals)
                ->make(true);
        }

        $states = SapPrimarySale::visibleToAuth()->whereNotNull('customer_state')->distinct()->orderBy('customer_state')->pluck('customer_state');

        // financial years (Apr - Mar) from the oldest posting date to today, newest first: [2026 => 'FY 26-27', ...]
        $fyStart = fn ($date) => $date->month >= 4 ? $date->year : $date->year - 1;
        $currentFy = $fyStart(now());
        $oldest = SapPrimarySale::visibleToAuth()->min('posting_date');
        $firstFy = $oldest ? min($fyStart(\Carbon\Carbon::parse($oldest)), $currentFy) : $currentFy;
        $financialYears = collect(range($currentFy, max($firstFy, $currentFy - 10)))
            ->mapWithKeys(fn ($y) => [$y => 'FY ' . substr((string) $y, -2) . '-' . substr((string) ($y + 1), -2)]);

        return view('sap_primary_sales.index', compact('states', 'financialYears', 'currentFy'));
    }

    public function upload(Request $request)
    {
        abort_if(Gate::denies('primary_sales_upload') || isDistributorUser(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $import = new SapPrimarySalesImport(auth()->id());
        Excel::import($import, $request->file('import_file'));

        if ($import->errors) {
            return back()->withErrors($import->errors);
        }
        // dashboard caches include this stamp → primary sales charts refresh immediately
        Cache::forever('elofic_dash:primary_version', now()->timestamp);

        $done = array_filter([
            $import->inserted ? "{$import->inserted} lines added" : null,
            $import->updated ? "{$import->updated} lines updated" : null,
            $import->deleted ? "{$import->deleted} lines deleted" : null,
        ]);

        return back()->with('success', 'Import done: ' . implode(', ', $done ?: ['no changes'])
            . ($import->skipped ? " ({$import->skipped} subtotal/blank rows skipped)." : '.'));
    }

    public function template()
    {
        abort_if(Gate::denies('primary_sales_template'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return Excel::download(new SapPrimarySalesTemplate, 'primary_sales_template.xlsx');
    }

    public function download(Request $request)
    {
        abort_if(Gate::denies('primary_sales_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $request->validate([
            'per_page' => ['nullable', 'integer', 'in:1000,5000,10000,20000'],
            'part' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->filtered($request);
        $name = 'primary_sales_' . now()->format('d-m-Y');

        // Download in parts: "per_page" rows per file, "part" = which file (same order as the export: oldest first)
        if ($perPage = (int) $request->input('per_page')) {
            $part = max(1, (int) $request->input('part', 1));
            $ids = $query->orderBy('posting_date')->orderBy('commercial_invoice_no')->orderBy('id')
                ->forPage($part, $perPage)->pluck('id');
            $query = SapPrimarySale::query()->visibleToAuth()->whereIn('id', $ids);
            $first = ($part - 1) * $perPage + 1;
            $name .= '_rows_' . $first . '-' . ($first + max($ids->count(), 1) - 1);
        }

        return Excel::download(new SapPrimarySalesExport($query), $name . '.xlsx');
    }

    /** Filters shared by the list, totals and export. */
    private function filtered(Request $request)
    {
        $query = SapPrimarySale::query()->visibleToAuth();

        if ($request->filled('from_date')) {
            $query->whereDate('posting_date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('posting_date', '<=', $request->input('to_date'));
        }
        if ($request->filled('state')) {
            $query->where('customer_state', $request->input('state'));
        }
        if ($request->filled('keyword')) {
            $k = '%' . trim($request->input('keyword')) . '%';
            $lineId = preg_match('/^ps\d+$/i', trim($request->input('keyword')))
                ? SapPrimarySale::parseLineId($request->input('keyword')) : null;
            $query->where(function ($q) use ($k, $lineId) {
                if ($lineId) {
                    $q->orWhere('id', $lineId);
                }
                $q->orWhere('commercial_invoice_no', 'like', $k)
                    ->orWhere('gst_invoice_no', 'like', $k)
                    ->orWhere('bill_to_code', 'like', $k)
                    ->orWhere('bill_to_name', 'like', $k)
                    ->orWhere('item_code', 'like', $k)
                    ->orWhere('item_description', 'like', $k);
            });
        }

        return $query;
    }
}
