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
 * - The customer is found by Customer Code (customers.customer_code, else customers.sap_code).
 * - Branch and division come from the customer's executive (users.branch_id / division_id).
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
                    $this->errors[] = "Row {$excelRow}: Customer Code \"{$code}\" not found.";
                    continue;
                }
                if ($matches->count() > 1) {
                    $this->errors[] = "Row {$excelRow}: Customer Code \"{$code}\" belongs to more than one customer (" . $matches->pluck('name')->implode(', ') . ').';
                    continue;
                }
                $customer = $matches->first();
            } else {
                $customer = $this->customersQuery()->where('c.id', $oldId)->first();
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
            $key = $customer->id . '|' . $type;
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
                    'customer_id' => $customer->id, 'type' => $type, 'month' => $month, 'year' => $year,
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
                SalesTargetCustomers::updateOrCreate(
                    ['customer_id' => $r['customer_id'], 'type' => $r['type'], 'month' => $r['month'], 'year' => $r['year']],
                    ['branch_id' => $r['branch_id'], 'div_id' => $r['div_id'], 'dealer' => $r['dealer'], 'target' => $r['target']]
                );
            }
        });

        $this->saved = count($records);
        $this->customers = count(array_unique(array_column($records, 'customer_id')));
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

    /** lower-case code => customers, matched on customer_code, else sap_code */
    private function customersByCode(array $codes): array
    {
        if (!$codes) {
            return [];
        }
        $norm = fn ($v) => mb_strtolower(trim((string) $v));
        $found = $this->customersQuery()->whereIn('c.customer_code', $codes)->get()->groupBy(fn ($c) => $norm($c->customer_code));

        $rest = array_values(array_filter($codes, fn ($c) => !isset($found[$norm($c)])));
        if ($rest && Schema::hasColumn('customers', 'sap_code')) {
            foreach ($this->customersQuery()->whereIn('c.sap_code', $rest)->get()->groupBy(fn ($c) => $norm($c->sap_code)) as $k => $list) {
                $found[$k] = $list;
            }
        }

        return $found->all();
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
