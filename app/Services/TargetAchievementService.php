<?php

namespace App\Services;

use App\Models\SalesTargetUsers;
use App\Models\SapPrimarySale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Achievement (in lakh) and achievement % of user targets (salestargetusers), by the row's type:
 *   secondary = orders created by the user in that month, less 35 % (same rule as before) / 1,00,000
 *   primary   = SAP primary sales (Value after discount) of the user's customers in that month / 1,00,000;
 *               a sale belongs to the user when the customer's executive is the user
 *               (same matching as the dashboard: Emp Code, else name).
 * Only rows whose values changed are written. A few grouped queries per financial year.
 */
class TargetAchievementService
{
    private const MONTHS = ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'];

    /** "2026-2027" → 2026; null/invalid → the current financial year. */
    public static function fyStart(?string $financialYear): int
    {
        if ($financialYear && preg_match('/^(\d{4})\s*-\s*\d{4}$/', trim($financialYear), $m)) {
            return (int) $m[1];
        }
        $today = Carbon::today();

        return $today->month >= 4 ? $today->year : $today->year - 1;
    }

    /** Recalculate the targets of one financial year (optionally only for some users). Returns rows updated. */
    public function refresh(?string $financialYear = null, ?array $userIds = null): int
    {
        $start = self::fyStart($financialYear);
        $from = Carbon::create($start, 4, 1)->toDateString();
        $to = Carbon::create($start + 1, 3, 31)->toDateString();

        $rows = SalesTargetUsers::query()
            ->where(function ($q) use ($start) {
                $q->where(fn ($x) => $x->where('year', $start)->whereIn('month', array_slice(self::MONTHS, 0, 9)))
                    ->orWhere(fn ($x) => $x->where('year', $start + 1)->whereIn('month', array_slice(self::MONTHS, 9)));
            })
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->get(['id', 'user_id', 'type', 'month', 'year', 'target', 'achievement', 'achievement_percent']);
        if ($rows->isEmpty()) {
            return 0;
        }
        $ids = $rows->pluck('user_id')->unique()->values()->all();
        $users = DB::table('users')->whereIn('id', $ids)->get(['id', 'name', 'employee_codes'])->keyBy('id');

        $secondary = $this->secondaryByUserMonth($ids, $from, $to);
        $primary = $this->primaryByUserMonth($users, $from, $to);

        $updated = 0;
        foreach ($rows as $row) {
            $ym = $this->ym($row->month, $row->year);
            if (!$ym) {
                continue;
            }
            $isPrimary = strtolower(trim((string) $row->type)) === 'primary';
            $achievement = $isPrimary
                ? round(($primary[$row->user_id][$ym] ?? 0) / 100000, 2)
                : $this->secondaryLakh($secondary[$row->user_id][$ym] ?? 0);
            $target = (float) $row->target;
            $percent = $target > 0 ? round($achievement * 100 / $target, 2) : 0.0;

            if ($row->achievement === null || $row->achievement_percent === null || abs((float) $row->achievement - $achievement) > 0.004 || abs((float) $row->achievement_percent - $percent) > 0.004) {
                SalesTargetUsers::whereKey($row->id)->update(['achievement' => $achievement, 'achievement_percent' => $percent]);
                $updated++;
            }
        }

        return $updated;
    }

    /** Previous rule kept: order value less 35 %, in lakh (nothing below Rs. 1). */
    private function secondaryLakh(float $ordersTotal): float
    {
        return $ordersTotal > 1 ? round(($ordersTotal - ($ordersTotal * 35 / 100)) / 100000, 2) : 0.0;
    }

    /** [user_id => ['Y-m' => order value]] */
    private function secondaryByUserMonth(array $userIds, string $from, string $to): array
    {
        $out = [];
        DB::table('orders')
            ->whereIn('created_by', $userIds)
            ->whereBetween('order_date', [$from, $to . ' 23:59:59'])
            ->when(Schema::hasColumn('orders', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->groupBy('created_by', 'ym')
            ->selectRaw("created_by, DATE_FORMAT(order_date, '%Y-%m') as ym, SUM(sub_total) as total")
            ->get()
            ->each(function ($r) use (&$out) {
                $out[$r->created_by][$r->ym] = (float) $r->total;
            });

        return $out;
    }

    /** [user_id => ['Y-m' => SAP value after discount]] matched by Emp Code, else by name. */
    private function primaryByUserMonth($users, string $from, string $to): array
    {
        if (!Schema::hasTable('sap_primary_sales')) {
            return [];
        }
        $norm = fn ($v) => mb_strtolower(trim((string) $v));
        $byCode = $users->filter(fn ($u) => trim((string) $u->employee_codes) !== '');
        $byName = $users->reject(fn ($u) => trim((string) $u->employee_codes) !== '')->filter(fn ($u) => trim((string) $u->name) !== '');

        $sum = function (string $column, array $values) use ($from, $to, $norm) {
            $totals = [];
            if (!$values) {
                return $totals;
            }
            SapPrimarySale::dashboardQuery()
                ->whereBetween('invoice_date', [$from, $to])
                ->whereIn($column, $values)
                ->groupBy($column, 'ym')
                ->selectRaw("{$column} as k, DATE_FORMAT(invoice_date, '%Y-%m') as ym, SUM(net_amount) as total")
                ->get()
                ->each(function ($r) use (&$totals, $norm) {
                    $totals[$norm($r->k)][$r->ym] = ($totals[$norm($r->k)][$r->ym] ?? 0) + (float) $r->total;
                });

            return $totals;
        };
        $codeTotals = $sum('emp_code', $byCode->pluck('employee_codes')->map(fn ($v) => trim($v))->unique()->values()->all());
        $nameTotals = $sum('sales_person', $byName->pluck('name')->map(fn ($v) => trim($v))->unique()->values()->all());

        $out = [];
        foreach ($byCode as $u) {
            $out[$u->id] = $codeTotals[$norm($u->employee_codes)] ?? [];
        }
        foreach ($byName as $u) {
            $out[$u->id] = $nameTotals[$norm($u->name)] ?? [];
        }

        return $out;
    }

    private function ym($month, $year): ?string
    {
        try {
            return Carbon::parse('1 ' . trim((string) $month) . ' ' . (int) $year)->format('Y-m');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
