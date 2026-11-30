<?php

namespace App\Imports;

use App\Models\SalesTargetUsers;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * User targets, same format as SalesTargetUsersTemplate:
 *   Emp Code | User Name | Type (primary / secondary) | 04/26 | 05/26 | … | 03/27
 * - The user is found by Emp Code (users.employee_codes); the branch is taken from the user.
 * - Month columns are MM/YY (Excel dates also work); a blank cell leaves that month unchanged.
 * - Rows without Emp Code (e.g. the hint row of the template) are skipped.
 * - Any wrong row => nothing is saved and the errors are listed (row numbers as in Excel).
 * Old files with a "User Id" column still work.
 */
class SalesTargetUsersImport implements ToCollection, WithHeadingRow
{
    use Importable;

    public int $saved = 0;
    public int $users = 0;
    /** @var string[] */
    public array $errors = [];

    public function collection(Collection $rows)
    {
        $first = $rows->first();
        if ($first && !$first->has('emp_code') && !$first->has('user_id')) {
            $this->errors[] = 'Wrong file format – "Emp Code" column not found. Download the template and use the same headings.';
            return;
        }

        // all Emp Codes of the file in one query
        $codes = $rows->pluck('emp_code')->map(fn ($c) => trim((string) $c))->filter()->unique()->values();
        $usersByCode = $codes->isEmpty() ? collect() : User::whereIn('employee_codes', $codes->all())
            ->get(['id', 'name', 'branch_id', 'employee_codes'])
            ->groupBy(fn ($u) => mb_strtolower(trim((string) $u->employee_codes)));

        $records = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            $excelRow = $i + 2; // heading is row 1
            $code = trim((string) ($row['emp_code'] ?? ''));
            $userId = trim((string) ($row['user_id'] ?? ''));
            if ($code === '' && $userId === '') {
                continue;
            }

            if ($code !== '') {
                $matches = $usersByCode[mb_strtolower($code)] ?? collect();
                if ($matches->isEmpty()) {
                    $this->errors[] = "Row {$excelRow}: Emp Code \"{$code}\" not found.";
                    continue;
                }
                if ($matches->count() > 1) {
                    $this->errors[] = "Row {$excelRow}: Emp Code \"{$code}\" belongs to more than one user (" . $matches->pluck('name')->implode(', ') . ').';
                    continue;
                }
                $user = $matches->first();
            } else {
                $user = User::find($userId, ['id', 'name', 'branch_id', 'employee_codes']);
                if (!$user) {
                    $this->errors[] = "Row {$excelRow}: User Id \"{$userId}\" not found.";
                    continue;
                }
            }

            $type = strtolower(trim((string) ($row['type'] ?? '')));
            if (!in_array($type, ['primary', 'secondary'], true)) {
                $this->errors[] = "Row {$excelRow}: Type must be primary or secondary.";
                continue;
            }
            $key = $user->id . '|' . $type;
            if (isset($seen[$key])) {
                $this->errors[] = "Row {$excelRow}: {$user->name} ({$type}) is already in row {$seen[$key]}.";
                continue;
            }
            $seen[$key] = $excelRow;

            // branch: old "Branch Id" column if given, else the user's (first) branch
            $branchId = trim((string) ($row['branch_id'] ?? ''));
            if ($branchId === '') {
                $branchId = trim(explode(',', (string) $user->branch_id)[0]) ?: null;
            }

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
                    'user_id' => $user->id, 'branch_id' => $branchId, 'type' => $type,
                    'month' => $month, 'year' => $year, 'target' => (float) $target,
                ];
            }
        }

        if ($this->errors) {
            $this->errors[] = 'Nothing was imported. Fix the rows above and upload again.';
            return;
        }

        DB::transaction(function () use ($records) {
            foreach ($records as $r) {
                SalesTargetUsers::updateOrCreate(
                    ['user_id' => $r['user_id'], 'type' => $r['type'], 'month' => $r['month'], 'year' => $r['year']],
                    ['branch_id' => $r['branch_id'], 'target' => $r['target']]
                );
            }
        });

        $this->saved = count($records);
        $this->users = count(array_unique(array_column($records, 'user_id')));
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
