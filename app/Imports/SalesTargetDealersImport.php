<?php

namespace App\Imports;

use App\Models\SalesTargetCustomers;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Dealer / distributor targets, same format as SalesTargetDealersTemplate:
 *   Customer Code | Name | Type (primary / secondary) | 04/26 | … | 03/27
 * - The code is looked up in customers (customer_code / sap_code), then master_distributors
 *   (distributor_code), then the SAP primary sales (Bill to code). The code is stored on the target
 *   (customer_code), customer_id only when the code is a customer.
 * - Branch and division come from the customer's / distributor's executive (users.branch_id / division_id).
 * - Month columns are MM/YY (Excel dates also work); a blank cell leaves that month unchanged.
 * - Rows without Customer Code (e.g. the template hint row) are skipped.
 * - Any wrong row => nothing is saved and the errors are listed (Excel row numbers).
 * Old files with a "Customer Id" column still work.
 */
class SalesTargetDealersImport implements ToCollection, WithHeadingRow
{
    use Importable;

    public int $saved = 0;
    public int $customers = 0;
    /** @var string[] */
    public array $errors = [];

    public function collection(Collection $rows)
    {
        $first = $rows->first();
        if ($first && !$first->has('customer_code') && !$first->has('customer_id')) {
            $this->errors[] = 'Wrong file format – "Customer Code" column not found. Download the template and use the same headings.';
            return;
        }

        $norm = fn ($v) => mb_strtolower(trim((string) $v));
        $codes = $rows->pluck('customer_code')->map(fn ($c) => trim((string) $c))->filter()->unique()->values()->all();
        $byCode = $this->customersByCode($codes);

        $records = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            $excelRow = $i + 2; // heading is row 1
            $code = trim((string) ($row['customer_code'] ?? ''));
            $oldId = trim((string) ($row['customer_id'] ?? ''));
            if ($code === '' && $oldId === '') {
                continue;
            }

            if ($code !== '') {
                $matches = $byCode[$norm($code)] ?? collect();
                if ($matches->isEmpty()) {
                    $this->errors[] = "Row {$excelRow}: Customer Code \"{$code}\" not found in customers, master distributors or primary sales.";
                    continue;
                }
                if ($matches->count() > 1) {
                    $this->errors[] = "Row {$excelRow}: Customer Code \"{$code}\" belongs to more than one customer (" . $matches->pluck('name')->implode(', ') . ').';
                    continue;
                }
                $customer = $matches->first();
            } else {
                $customer = $this->customersQuery()->where('c.id', $oldId)->first();
                if ($customer) {
                    $customer->code = (string) ($customer->customer_code ?: ($customer->sap_code ?? '')) ?: null;
                }
                if (!$customer) {
                    $this->errors[] = "Row {$excelRow}: Customer Id \"{$oldId}\" not found.";
                    continue;
                }
            }

            $type = strtolower(trim((string) ($row['type'] ?? '')));
            if (!in_array($type, ['primary', 'secondary'], true)) {
                $this->errors[] = "Row {$excelRow}: Type must be primary or secondary.";
                continue;
            }
            $key = ($customer->code ?? ('id:' . $customer->id)) . '|' . $type;
            if (isset($seen[$key])) {
                $this->errors[] = "Row {$excelRow}: {$customer->name} ({$type}) is already in row {$seen[$key]}.";
                continue;
            }
            $seen[$key] = $excelRow;

            $name = trim((string) ($row['name'] ?? $row['dealer'] ?? '')) ?: $customer->name;
            $branchId = trim((string) ($row['branch_id'] ?? '')) ?: (trim(explode(',', (string) $customer->branch_id)[0]) ?: null);
            $divId = trim((string) ($row['div_id'] ?? '')) ?: ($customer->division_id ?: null);

            foreach ($row as $heading => $value) {
                [$month, $year] = $this->monthOf((string) $heading);
                if (!$month || $value === null || trim((string) $value) === '') {
                    continue;
                }
                $target = str_replace([',', ' '], '', (string) $value);
                if (!is_numeric($target)) {
                    $this->errors[] = "Row {$excelRow}: target \"{$value}\" for {$month} {$year} is not a number.";
                    continue;
                }
                $records[] = [
                    'customer_id' => $customer->id, 'customer_code' => $customer->code ?? null, 'type' => $type, 'month' => $month, 'year' => $year,
                    'branch_id' => $branchId, 'div_id' => $divId, 'dealer' => $name, 'target' => (float) $target,
                ];
            }
        }

        if ($this->errors) {
            $this->errors[] = 'Nothing was imported. Fix the rows above and upload again.';
            return;
        }

        DB::transaction(function () use ($records) {
            foreach ($records as $r) {
                // same target row: by code (also finds rows saved before the code existed, via customer_id)
                $existing = SalesTargetCustomers::where('type', $r['type'])->where('month', $r['month'])->where('year', $r['year'])
                    ->where(function ($q) use ($r) {
                        if ($r['customer_code']) {
                            $q->where('customer_code', $r['customer_code']);
                        }
                        if ($r['customer_id']) {
                            $q->orWhere('customer_id', $r['customer_id']);
                        }
                    })->first();
                $values = ['customer_id' => $r['customer_id'], 'customer_code' => $r['customer_code'], 'branch_id' => $r['branch_id'],
                    'div_id' => $r['div_id'], 'dealer' => $r['dealer'], 'target' => $r['target']];
                $existing
                    ? $existing->update($values)
                    : SalesTargetCustomers::create($values + ['type' => $r['type'], 'month' => $r['month'], 'year' => $r['year']]);
            }
        });

        $this->saved = count($records);
        $this->customers = count(array_unique(array_map(fn ($r) => $r['customer_code'] ?: 'id:' . $r['customer_id'], $records)));
    }

    /** customers with their executive's branch / division */
    private function customersQuery()
    {
        return DB::table('customers as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.executive_id')
            ->when(Schema::hasColumn('customers', 'deleted_at'), fn ($q) => $q->whereNull('c.deleted_at'))
            ->select(['c.id', 'c.name', 'c.customer_code', 'u.branch_id'])
            ->when(Schema::hasColumn('customers', 'sap_code'), fn ($q) => $q->addSelect('c.sap_code'))
            ->when(Schema::hasColumn('users', 'division_id'), fn ($q) => $q->addSelect('u.division_id'), fn ($q) => $q->addSelect(DB::raw('NULL as division_id')));
    }

    /**
     * lower-case code => matches (objects with id = customer id or null, name, code, branch_id, division_id).
     * Order: customers.customer_code, customers.sap_code, master_distributors.distributor_code,
     * sap_primary_sales.bill_to_code.
     */
    private function customersByCode(array $codes): array
    {
        if (!$codes) {
            return [];
        }
        $norm = fn ($v) => mb_strtolower(trim((string) $v));
        $found = [];
        $add = function ($list, string $column) use (&$found, $norm) {
            foreach (collect($list)->groupBy(fn ($r) => $norm($r->{$column})) as $k => $rows) {
                $found[$k] = $found[$k] ?? $rows->map(function ($r) use ($column) {
                    $r->code = trim((string) $r->{$column});
                    return $r;
                });
            }
        };
        $rest = fn () => array_values(array_filter($codes, fn ($c) => !isset($found[$norm($c)])));

        $add($this->customersQuery()->whereIn('c.customer_code', $codes)->get(), 'customer_code');
        if ($rest() && Schema::hasColumn('customers', 'sap_code')) {
            $add($this->customersQuery()->whereIn('c.sap_code', $rest())->get(), 'sap_code');
        }

        if ($rest() && Schema::hasTable('master_distributors')) {
            $distributors = DB::table('master_distributors')
                ->whereIn('distributor_code', $rest())
                ->when(Schema::hasColumn('master_distributors', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get(['distributor_code', 'legal_name', 'trade_name', 'sales_executive_id']);
            $execIds = $distributors->map(function ($d) {
                $ids = json_decode((string) $d->sales_executive_id, true);
                return (int) (is_array($ids) ? ($ids[0] ?? 0) : $d->sales_executive_id);
            })->filter()->unique()->all();
            $execs = DB::table('users')->whereIn('id', $execIds)
                ->get(Schema::hasColumn('users', 'division_id') ? ['id', 'branch_id', 'division_id'] : ['id', 'branch_id'])
                ->keyBy('id');
            $add($distributors->map(function ($d) use ($execs) {
                $ids = json_decode((string) $d->sales_executive_id, true);
                $exec = $execs[(int) (is_array($ids) ? ($ids[0] ?? 0) : $d->sales_executive_id)] ?? null;
                return (object) ['id' => null, 'name' => $d->trade_name ?: $d->legal_name, 'distributor_code' => $d->distributor_code,
                    'branch_id' => $exec->branch_id ?? null, 'division_id' => $exec->division_id ?? null];
            }), 'distributor_code');
        }

        if ($rest() && Schema::hasTable('sap_primary_sales')) {
            $add(DB::table('sap_primary_sales')->whereIn('bill_to_code', $rest())
                ->groupBy('bill_to_code')
                ->selectRaw('NULL as id, MAX(bill_to_name) as name, bill_to_code, NULL as branch_id, NULL as division_id')
                ->get(), 'bill_to_code');
        }

        return $found;
    }

    /** Heading "0426" (slug of 04/26) or an Excel date number => ['Apr', '2026']; else [null, null]. */
    private function monthOf(string $heading): array
    {
        if (preg_match('/^(\d{2})(\d{2})$/', $heading, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            $date = Carbon::create(2000 + (int) $m[2], (int) $m[1], 1);
        } elseif (is_numeric($heading) && $heading > 40000) {
            $date = Carbon::createFromTimestamp(((float) $heading - 25569) * 86400);
        } else {
            return [null, null];
        }

        return [$date->format('M'), $date->format('Y')];
    }
}
