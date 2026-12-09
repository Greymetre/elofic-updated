<?php

namespace App\Exports;

use App\Models\SapPrimarySale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Top Distributor report (screen + export) on SAP primary sales (sap_primary_sales, value after discount),
 * one row per Bill to code, ranked by sale. Filters: financial year, months, distributor, sales person.
 */
class TopDealerExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    private Request $request;
    /** @var array<int, array{key: string, label: string}> month columns of the export */
    private array $monthCols = [];
    private int $rank = 0;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /** [fy start year, 'FY 26-27'] of the request, else the running financial year. */
    public static function financialYear(Request $request): array
    {
        $fy = (string) $request->input('financial_year', '');
        if (preg_match('/^(\d{4})/', $fy, $m)) {
            $start = (int) $m[1];
        } else {
            $today = Carbon::today();
            $start = $today->month >= 4 ? $today->year : $today->year - 1;
        }

        return [$start, 'FY ' . substr((string) $start, -2) . '-' . substr((string) ($start + 1), -2)];
    }

    /** Months of the period as ['2026-04' => 'Apr 2026', ...]: the chosen months of the FY, else the whole FY up to this month. */
    public static function months(Request $request): array
    {
        [$start] = self::financialYear($request);
        $chosen = array_filter((array) $request->input('month', []));
        $thisMonth = Carbon::today()->startOfMonth();
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $date = Carbon::create($start, 4, 1)->addMonthsNoOverflow($i);
            if ($chosen ? in_array($date->format('M'), $chosen, true) : $date->lte($thisMonth)) {
                $out[$date->format('Y-m')] = $date->format('M Y');
            }
        }
        if (!$out) { // FY in the future: keep its first month so the query stays valid
            $date = Carbon::create($start, 4, 1);
            $out[$date->format('Y-m')] = $date->format('M Y');
        }

        return $out;
    }

    /** Grouped query: one row per distributor (Bill to code) with total sale, invoices and month-wise sale. */
    public static function query(Request $request, bool $withMonths = false)
    {
        $months = self::months($request);
        $keys = array_keys($months);
        $from = Carbon::createFromFormat('Y-m', reset($keys))->startOfMonth()->toDateString();
        $to = Carbon::createFromFormat('Y-m', end($keys))->endOfMonth()->toDateString();

        $query = SapPrimarySale::dashboardQuery($from, $to)
            ->whereBetween('invoice_date', [$from, $to]);
        if (count($months) < 12 && array_filter((array) $request->input('month', []))) {
            $query->whereIn(DB::raw("DATE_FORMAT(invoice_date, '%Y-%m')"), $keys);
        }

        // team scope: everyone below superadmin / Admin sees only their reporting employees' distributors
        $user = Auth::user();
        if (isDistributorUser()) {
            // a distributor sees only its own Bill to code
            $query->whereIn('dealer_code', authDistributorCodes());
        } elseif ($user && !$user->hasRole('superadmin') && !$user->hasRole('Admin')) {
            $query->whereIn('user_id', getUsersReportingToAuth());
        }
        if ($request->filled('dealer_id')) {
            $query->where('dealer_code', $request->input('dealer_id'));
        }
        if ($request->filled('executive_id')) {
            $query->where('user_id', $request->input('executive_id'));
        }

        $query->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
            ->groupBy('dealer_code')
            ->selectRaw("dealer_code, MAX(dealer) as dealer, MAX(city) as city, MAX(state) as state,
                MAX(sales_person) as sales_person, COUNT(DISTINCT invoiceno) as invoices,
                SUM(quantity) as qty, SUM(net_amount) as total_net_amounts");
        if ($withMonths) {
            foreach ($keys as $key) {
                $alias = 'm_' . str_replace('-', '_', $key);
                $query->selectRaw("SUM(CASE WHEN DATE_FORMAT(invoice_date, '%Y-%m') = ? THEN net_amount ELSE 0 END) as {$alias}", [$key]);
            }
        }

        return $query->orderByDesc('total_net_amounts');
    }

    /** Month columns of the export, built once (headings() and collection() both need them). */
    private function monthCols(): array
    {
        if (!$this->monthCols) {
            foreach (self::months($this->request) as $key => $label) {
                $this->monthCols[] = ['key' => 'm_' . str_replace('-', '_', $key), 'label' => $label];
            }
        }

        return $this->monthCols;
    }

    public function collection()
    {
        $this->monthCols();

        return self::query($this->request, true)->get();
    }

    public function headings(): array
    {
        $this->monthCols();

        return array_merge(
            ['Rank', 'Distributor Code', 'Distributor Name', 'City', 'State', 'Sales Person', 'Invoices'],
            array_map(fn ($c) => $c['label'] . ' (L)', $this->monthCols),
            ['T-SALE (L)', 'AVR SALE (L)', 'PROJ SALE (L)', 'SLAB', 'Proj SLAB']
        );
    }

    public function map($row): array
    {
        $lakh = fn ($v) => round(((float) $v) / 100000, 2);
        $total = $lakh($row->total_net_amounts);
        $avg = $this->monthCols ? round($total / count($this->monthCols), 2) : 0;
        $proj = round($avg * 12, 2);

        $out = [++$this->rank, $row->dealer_code, $row->dealer, $row->city, $row->state, $row->sales_person, (int) $row->invoices];
        foreach ($this->monthCols as $col) {
            $out[] = $lakh($row->{$col['key']} ?? 0);
        }

        return array_merge($out, [$total, $avg, $proj, self::slab($total), self::slab($proj)]);
    }

    /** Sale band in lakh. */
    public static function slab(float $lakh): string
    {
        return match (true) {
            $lakh >= 500 => '5Cr+',
            $lakh >= 100 => '1Cr-5Cr',
            $lakh >= 75 => '75L-1Cr',
            $lakh >= 50 => '50L-75L',
            $lakh >= 25 => '25L-50L',
            $lakh >= 15 => '15L-25L',
            $lakh >= 10 => '10L-15L',
            $lakh >= 5 => '5L-10L',
            default => '0L-5L',
        };
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $lastRow = $event->sheet->getHighestDataRow();
                $lastColumn = $event->sheet->getHighestDataColumn();

                $event->sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '336677']],
                ]);
                $event->sheet->getStyle('A1:' . $lastColumn . $lastRow)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['argb' => '000000']]],
                ]);
                $event->sheet->freezePane('D2');
            },
        ];
    }
}
