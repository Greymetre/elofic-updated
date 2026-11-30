<?php

namespace App\Imports;

use App\Models\SapPrimarySale;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports the SAP primary sales (billing) export, or our own export file.
 *
 * - Columns are matched by heading (order/spacing/case don't matter).
 * - SAP subtotal rows (only "Net Value" filled, no Item code) are skipped.
 * - "System ID" filled  => that line is updated, or deleted when "Delete (Y/N)" = Y.
 * - "System ID" blank   => new line. If none of an invoice's rows in the file
 *   carry a System ID (fresh SAP file), the invoice's old lines are replaced,
 *   so uploading the same SAP file twice never duplicates.
 */
class SapPrimarySalesImport implements ToCollection
{
    public int $inserted = 0;
    public int $updated = 0;
    public int $deleted = 0;
    public int $invoices = 0;
    public int $skipped = 0;
    /** @var string[] */
    public array $errors = [];

    public function __construct(private ?int $userId = null)
    {
    }

    public function collection(Collection $rows)
    {
        $rows = $rows->values();
        $map = $this->headerMap($rows->first() ? $rows->first()->toArray() : []);

        $missing = array_diff(['commercial_invoice_no', 'item_code', 'basic_value'], array_values($map));
        if ($missing) {
            $labels = array_keys(array_intersect(SapPrimarySale::COLUMNS, $missing));
            $this->errors[] = 'Wrong file format – missing column(s): ' . implode(', ', $labels) . '. Download the template and use the same headings.';
            return;
        }

        $now = now();
        $new = [];        // rows without System ID
        $updates = [];    // id => data
        $deleteIds = [];
        $invoicesWithIds = [];

        foreach ($rows->slice(1) as $i => $row) {
            $excelRow = $i + 1;
            $data = [];
            foreach ($map as $index => $column) {
                $data[$column] = $row[$index] ?? null;
            }

            $rawId = $data['_id'] ?? null;
            $id = SapPrimarySale::parseLineId($rawId);
            $delete = in_array(strtoupper(trim((string) ($data['_delete'] ?? ''))), ['Y', 'YES', '1', 'TRUE'], true);
            unset($data['_id'], $data['_delete']);

            if (!blank($rawId) && !$id) {
                $this->errors[] = "Row {$excelRow}: invalid System ID \"{$rawId}\".";
                continue;
            }
            if ($id && (isset($updates[$id]) || isset($deleteIds[$id]))) {
                $this->errors[] = "Row {$excelRow}: System ID " . SapPrimarySale::formatLineId($id) . ' appears more than once.';
                continue;
            }

            if ($delete) {
                if ($id) {
                    $deleteIds[$id] = $excelRow;
                } else {
                    $this->skipped++; // Delete = Y on a line that was never imported
                }
                continue;
            }

            // Subtotal / grand total / blank rows from SAP have no item code.
            if (blank($data['commercial_invoice_no']) || blank($data['item_code'])) {
                if ($id) {
                    $this->errors[] = "Row {$excelRow}: Commercial invoice No and Item code are required.";
                } else {
                    $this->skipped++;
                }
                continue;
            }

            foreach ($data as $column => $value) {
                if (in_array($column, SapPrimarySale::DATE_COLUMNS, true)) {
                    $data[$column] = $this->toDate($value);
                } elseif (in_array($column, SapPrimarySale::NUMBER_COLUMNS, true)) {
                    $data[$column] = $this->toNumber($value);
                } else {
                    $data[$column] = blank($value) ? null : trim((string) $value);
                }
            }
            $data['commercial_invoice_no'] = (string) $data['commercial_invoice_no'];

            $data['value_after_discount'] = SapPrimarySale::valueAfterDiscount(
                $data['basic_value'] ?? 0,
                $data['trade_dis_value'] ?? 0,
                $data['trade_dis_manual'] ?? 0
            );
            $data['uploaded_by'] = $this->userId;
            $data['updated_at'] = $now;

            if ($id) {
                $updates[$id] = $data;
                $invoicesWithIds[$data['commercial_invoice_no']] = true;
            } else {
                $data['created_at'] = $now;
                // keep every row with the same keys for bulk insert
                $new[] = array_merge(array_fill_keys(array_values(SapPrimarySale::COLUMNS), null), $data);
            }
        }

        // Every System ID in the file must exist.
        $ids = array_merge(array_keys($updates), array_keys($deleteIds));
        if ($ids) {
            $found = [];
            foreach (array_chunk($ids, 1000) as $chunk) {
                $found = array_merge($found, SapPrimarySale::whereIn('id', $chunk)->pluck('id')->all());
            }
            foreach (array_diff($ids, $found) as $missingId) {
                $this->errors[] = 'System ID ' . SapPrimarySale::formatLineId($missingId) . ' not found (already deleted?).';
            }
            // Invoices of lines being deleted also count as "has System IDs".
            foreach (array_chunk(array_keys($deleteIds), 1000) as $chunk) {
                foreach (SapPrimarySale::whereIn('id', $chunk)->pluck('commercial_invoice_no') as $no) {
                    $invoicesWithIds[$no] = true;
                }
            }
        }

        if ($this->errors) {
            $this->errors[] = 'Nothing was imported. Fix the rows above and upload again.';
            return;
        }
        if (!$new && !$updates && !$deleteIds) {
            $this->errors[] = 'No invoice lines found in the file.';
            return;
        }

        // Fresh SAP invoices (no System ID anywhere in the file) replace their old lines.
        $replaceInvoices = array_values(array_diff(
            array_unique(array_column($new, 'commercial_invoice_no')),
            array_keys($invoicesWithIds)
        ));

        DB::transaction(function () use ($new, $updates, $deleteIds, $replaceInvoices) {
            foreach (array_chunk(array_keys($deleteIds), 1000) as $chunk) {
                $this->deleted += SapPrimarySale::whereIn('id', $chunk)->delete();
            }
            foreach ($updates as $id => $data) {
                SapPrimarySale::whereKey($id)->update($data);
            }
            $this->updated = count($updates);
            foreach (array_chunk($replaceInvoices, 500) as $chunk) {
                SapPrimarySale::whereIn('commercial_invoice_no', $chunk)->delete();
            }
            foreach (array_chunk($new, 500) as $chunk) {
                SapPrimarySale::insert($chunk);
            }
        });

        $this->inserted = count($new);
        $this->invoices = count(array_unique(array_merge(
            array_column($new, 'commercial_invoice_no'),
            array_column($updates, 'commercial_invoice_no')
        )));
    }

    /** column index => DB column, by comparing normalised headings. */
    private function headerMap(array $header): array
    {
        $norm = fn ($s) => strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $s));
        $known = [];
        foreach (SapPrimarySale::COLUMNS as $heading => $column) {
            $known[$norm($heading)] = $column;
        }
        // extra columns of our own export ("Value after discount" is recalculated, so ignored)
        foreach ([SapPrimarySale::ID_HEADING, 'System Id No', 'Line ID'] as $h) {
            $known[$norm($h)] = '_id';
        }
        foreach ([SapPrimarySale::DELETE_HEADING, 'Delete', 'Delete Y/N'] as $h) {
            $known[$norm($h)] = '_delete';
        }

        $map = [];
        foreach ($header as $index => $heading) {
            if (isset($known[$norm($heading)])) {
                $map[$index] = $known[$norm($heading)];
            }
        }
        return $map;
    }

    private function toDate($value): ?string
    {
        if (blank($value)) {
            return null;
        }
        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        $value = trim((string) $value);
        foreach (['d.m.Y', 'd-m-Y', 'd/m/Y', 'Y-m-d', 'd.m.y', 'd-M-Y', 'd-M-y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function toNumber($value): float
    {
        if (blank($value)) {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        // "1,234.50" or "914.40-" (SAP trailing minus)
        $v = str_replace([',', ' '], '', (string) $value);
        if (str_ends_with($v, '-')) {
            $v = '-' . substr($v, 0, -1);
        }
        return is_numeric($v) ? (float) $v : 0.0;
    }
}
