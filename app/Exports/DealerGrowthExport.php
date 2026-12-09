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
 * Distributor Growth report (screen + export) on SAP primary sales (value after discount):
 * per distributor (Bill to code) the sale of the chosen months this year (CY) against the same months
 * last year (LY), growth value and %. The running month is compared up to the same day last year.
 * Financial year / month rules are shared with the Top Distributor report (TopDealerExport).
 */
class DealerGrowthExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    public const REMARKS = [
        '1' => 'Inactive (no sale this year)',
        '2' => 'New (no sale last year)',
        '3' => 'De-growth',
        '4' => 'Growth',
    ];

    private Request $request;
    private array $monthCols = [];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /** ['2026-04' => ['label' => 'Apr', 'ly' => '2025-04'], ...] for the chosen period. */
    public static function periodMonths(Request $request): array
    {
        $out = [];
        foreach (array_keys(TopDealerExport::months($request)) as $key) {
            $date = Carbon::createFromFormat('Y-m-d', $key . '-01');
            $out[$key] = ['label' => $date->format('M'), 'ly' => $date->copy()->subYearNoOverflow()->format('Y-m')];
        }

        return $out;
    }

    /** One row per distributor: cy, ly, growth, growth_pct (+ m_cy_YYYY_MM / m_ly_YYYY_MM when $withMonths). */
    public static function query(Request $request, bool $withMonths = false)
    {
        $months = self::periodMonths($request);
        $cyKeys = array_keys($months);
        $lyKeys = array_column($months, 'ly');
        $from = Carbon::createFromFormat('Y-m-d', reset($lyKeys) . '-01')->toDateString();
        $to = Carbon::createFromFormat('Y-m-d', end($cyKeys) . '-01')->endOfMonth()->toDateString();
        // running month: this year up to today, last year up to the same day
        $today = Carbon::today();
        $cyCap = $today->toDateString();
        $lyCap = $today->copy()->subYearNoOverflow()->toDateString();

        $in = fn (array $keys) => implode(',', array_fill(0, count($keys), '?'));
        $cySql = "CASE WHEN DATE_FORMAT(invoice_date, '%Y-%m') IN ({$in($cyKeys)}) AND invoice_date <= ? THEN net_amount ELSE 0 END";
        $lySql = "CASE WHEN DATE_FORMAT(invoice_date, '%Y-%m') IN ({$in($lyKeys)}) AND invoice_date <= ? THEN net_amount ELSE 0 END";
        $cyBind = array_merge($cyKeys, [$cyCap]);
        $lyBind = array_merge($lyKeys, [$lyCap]);

        $grouped = SapPrimarySale::dashboardQuery($from, $to)
            ->whereBetween('invoice_date', [$from, $to])
            ->whereNotNull('dealer_code')->where('dealer_code', '<>', '');

        $user = Auth::user();
        if (isDistributorUser()) {
            $grouped->whereIn('dealer_code', authDistributorCodes());
        } elseif ($user && !$user->hasRole('superadmin') && !$user->hasRole('Admin')) {
            $grouped->whereIn('user_id', getUsersReportingToAuth());
        }
        if ($request->filled('dealer_id')) {
            $grouped->where('dealer_code', $request->input('dealer_id'));
        }
        if ($request->filled('executive_id')) {
            $grouped->where('user_id', $request->input('executive_id'));
        }

        $grouped->groupBy('dealer_code')
            ->selectRaw('dealer_code, MAX(dealer) as dealer, MAX(city) as city, MAX(state) as state, MAX(sales_person) as sales_person')
            ->selectRaw("SUM({$cySql}) as cy", $cyBind)
            ->selectRaw("SUM({$lySql}) as ly", $lyBind);
        if ($withMonths) {
            foreach ($months as $key => $m) {
                $c = str_replace('-', '_', $key);
                $grouped->selectRaw("SUM(CASE WHEN DATE_FORMAT(invoice_date, '%Y-%m') = ? AND invoice_date <= ? THEN net_amount ELSE 0 END) as m_ly_{$c}", [$m['ly'], $lyCap])
                    ->selectRaw("SUM(CASE WHEN DATE_FORMAT(invoice_date, '%Y-%m') = ? AND invoice_date <= ? THEN net_amount ELSE 0 END) as m_cy_{$c}", [$key, $cyCap]);
            }
        }

        $query = DB::query()->fromSub($grouped, 'g')
            ->select('g.*')
            ->selectRaw('g.cy - g.ly as growth, CASE WHEN g.ly > 0 THEN (g.cy - g.ly) / g.ly * 100 END as growth_pct')
            ->where(fn ($q) => $q->where('g.cy', '>', 0)->orWhere('g.ly', '>', 0));

        switch ((string) $request->input('remark')) {
            case '1': $query->where('g.cy', '<=', 0)->where('g.ly', '>', 0); break;
            case '2': $query->where('g.ly', '<=', 0)->where('g.cy', '>', 0); break;
            case '3': $query->where('g.ly', '>', 0)->whereColumn('g.cy', '<', 'g.ly'); break;
            case '4': $query->where('g.ly', '>', 0)->whereColumn('g.cy', '>', 'g.ly'); break;
        }

        return match ((string) $request->input('sort')) {
            'growth_value' => $query->orderByDesc('growth'),
            'cy' => $query->orderByDesc('g.cy'),
            'degrowth' => $query->orderBy('growth'),
            default => $query->orderByRaw('growth_pct IS NULL, growth_pct DESC')->orderByDesc('g.cy'),
        };
    }

    public static function remarkOf($row): string
    {
        $cy = (float) $row->cy;
        $ly = (float) $row->ly;
        return match (true) {
            $ly <= 0 => 'New',
            $cy <= 0 => 'Inactive',
            $cy < $ly => 'De-growth',
            $cy > $ly => 'Growth',
            default => 'Flat',
        };
    }

    public function collection()
    {
        $this->monthCols = self::periodMonths($this->request);

        return self::query($this->request, true)->get();
    }

    public function headings(): array
    {
        $this->monthCols = $this->monthCols ?: self::periodMonths($this->request);
        $cols = ['Distributor Code', 'Distributor Name', 'City', 'State', 'Sales Person'];
        foreach ($this->monthCols as $key => $m) {
            $cols[] = $m['label'] . ' ' . substr($m['ly'], 0, 4) . ' (L)';
            $cols[] = $m['label'] . ' ' . substr($key, 0, 4) . ' (L)';
        }

        return array_merge($cols, ['LYTD (L)', 'CYTD (L)', 'Growth (L)', 'Growth %', 'Remark']);
    }

    public function map($row): array
    {
        $lakh = fn ($v) => round(((float) $v) / 100000, 2);
        $out = [$row->dealer_code, $row->dealer, $row->city, $row->state, $row->sales_person];
        foreach (array_keys($this->monthCols) as $key) {
            $c = str_replace('-', '_', $key);
            $out[] = $lakh($row->{'m_ly_' . $c} ?? 0);
            $out[] = $lakh($row->{'m_cy_' . $c} ?? 0);
        }

        return array_merge($out, [
            $lakh($row->ly),
            $lakh($row->cy),
            $lakh($row->growth),
            $row->growth_pct === null ? '-' : round((float) $row->growth_pct, 2),
            self::remarkOf($row),
        ]);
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
                $event->sheet->freezePane('C2');
            },
        ];
    }
}
