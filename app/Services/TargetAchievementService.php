<?php

namespace App\Services;

use App\Models\SalesTargetUsers;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Achievement (in lakh) and achievement % of user targets (salestargetusers), by the row's type:
 *   secondary = orders created by the user in that month, less 35 % (same rule as before) / 1,00,000
 *   primary   = SAP primary sales (Value after discount) in that month / 1,00,000 of the distributors
 *               (Bill to code) handled by the user or the user's team – see primaryByUserMonth().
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
        return round(self::secondaryValue($ordersTotal) / 100000, 2);
    }

    /** Secondary achievement in rupees from an order value: less 35 % (nothing below Rs. 1). */
    public static function secondaryValue(float $ordersTotal): float
    {
        return $ordersTotal > 1 ? $ordersTotal - ($ordersTotal * 35 / 100) : 0.0;
    }

    /** [user_id => ['Y-m' => order value]] */
    public function secondaryByUserMonth(array $userIds, string $from, string $to): array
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

    /**
     * [user_id => ['Y-m' => SAP value after discount]].
     * SAP "Bill to code" = distributor: master_distributors.distributor_code (sales_executive_id = JSON list
     * of users) or customers.sap_code (executive_id). A user gets the sales of every distributor handled by
     * the user or by anyone reporting to the user (whole team), each distributor counted once.
     */
    public function primaryByUserMonth($users, string $from, string $to): array
    {
        if (!Schema::hasTable('sap_primary_sales')) {
            return [];
        }
        $norm = fn ($code) => self::normCode($code);

        // SAP sales per distributor code and month
        $sales = [];
        DB::table('sap_primary_sales')
            ->whereBetween('posting_date', [$from, $to])
            ->groupBy('bill_to_code', 'ym')
            ->selectRaw("bill_to_code, DATE_FORMAT(posting_date, '%Y-%m') as ym, SUM(value_after_discount) as total")
            ->get()
            ->each(function ($r) use (&$sales, $norm) {
                $k = $norm($r->bill_to_code);
                if ($k !== '') {
                    $sales[$k][$r->ym] = ($sales[$k][$r->ym] ?? 0) + (float) $r->total;
                }
            });
        if (!$sales) {
            return [];
        }

        $executives = $this->primaryExecutivesByCode();

        // team of each target user = the user + everyone reporting below (any depth)
        $children = [];
        DB::table('users')->whereNotNull('reportingid')->get(['id', 'reportingid'])
            ->each(function ($u) use (&$children) {
                $children[(int) $u->reportingid][] = (int) $u->id;
            });
        $team = function (int $userId) use ($children) {
            $seen = [$userId => true];
            $queue = [$userId];
            while ($queue) {
                foreach ($children[array_shift($queue)] ?? [] as $child) {
                    if (!isset($seen[$child])) {
                        $seen[$child] = true;
                        $queue[] = $child;
                    }
                }
            }
            return $seen;
        };

        $out = [];
        foreach ($users as $u) {
            $members = $team((int) $u->id);
            foreach ($executives as $code => $execIds) {
                if (!isset($sales[$code]) || !array_intersect_key($execIds, $members)) {
                    continue;
                }
                foreach ($sales[$code] as $ym => $value) {
                    $out[$u->id][$ym] = ($out[$u->id][$ym] ?? 0) + $value;
                }
            }
        }

        return $out;
    }

    /** SAP "Bill to code" as matched against distributor codes: lower case, no leading zeros. */
    private static function normCode($code): string
    {
        return ltrim(mb_strtolower(trim((string) $code)), '0');
    }

    /** Ids in master_distributors.sales_executive_id (JSON list, or a single id in old rows). */
    private static function executiveIds($value): array
    {
        $ids = json_decode((string) $value, true);
        $ids = is_array($ids) ? $ids : [$value];

        return array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
    }

    /**
     * [normalised distributor code => [user_id => true]]: master_distributors.distributor_code
     * (sales_executive_id) and customers.sap_code (executive_id).
     */
    public function primaryExecutivesByCode(): array
    {
        $executives = [];
        if (Schema::hasTable('master_distributors')) {
            DB::table('master_distributors')
                ->when(Schema::hasColumn('master_distributors', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->whereNotNull('distributor_code')
                ->get(['distributor_code', 'sales_executive_id'])
                ->each(function ($d) use (&$executives) {
                    foreach (self::executiveIds($d->sales_executive_id) as $id) {
                        $executives[self::normCode($d->distributor_code)][$id] = true;
                    }
                });
        }
        if (Schema::hasColumn('customers', 'sap_code')) {
            DB::table('customers')
                ->whereNotNull('sap_code')->where('sap_code', '<>', '')->whereNotNull('executive_id')
                ->when(Schema::hasColumn('customers', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get(['sap_code', 'executive_id'])
                ->each(function ($c) use (&$executives) {
                    $executives[self::normCode($c->sap_code)][(int) $c->executive_id] = true;
                });
        }

        return $executives;
    }

    /** Normalised distributor codes (see normCode) handled by any of the given users. */
    public function primaryCodesForUsers(array $userIds): array
    {
        $ids = array_flip(array_map('intval', $userIds));
        $codes = [];
        foreach ($this->primaryExecutivesByCode() as $code => $executives) {
            if ((string) $code !== '' && array_intersect_key($executives, $ids)) {
                $codes[] = (string) $code;
            }
        }

        return $codes;
    }

    /** SQL expression of sap_primary_sales.bill_to_code normalised the same way as normCode(). */
    public static function normCodeSql(string $column = 'bill_to_code'): string
    {
        return "TRIM(LEADING '0' FROM LOWER(TRIM({$column})))";
    }

    /** [user_id => number of primary customers (master_distributors) assigned to the user]. */
    public function assignedDistributorCounts(): array
    {
        if (!Schema::hasTable('master_distributors')) {
            return [];
        }
        $counts = [];
        DB::table('master_distributors')
            ->when(Schema::hasColumn('master_distributors', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->whereNotNull('sales_executive_id')
            ->pluck('sales_executive_id')
            ->each(function ($value) use (&$counts) {
                foreach (self::executiveIds($value) as $id) {
                    $counts[$id] = ($counts[$id] ?? 0) + 1;
                }
            });

        return $counts;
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
