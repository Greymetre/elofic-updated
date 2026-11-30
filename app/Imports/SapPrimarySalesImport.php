<?php

namespace App\Imports;

use App\Models\SapPrimarySale;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports the SAP primary sales (billing) export as-is.
 *
 * - Columns are matched by heading (order/spacing/case don't matter).
 * - SAP subtotal rows (only "Net Value" filled, no Item code) are skipped.
 * - Re-uploading is safe: every invoice in the file replaces the lines
 *   already stored for that invoice number.
 */
class SapPrimarySalesImport implements ToCollection
{
    public int $inserted = 0;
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
        $lines = [];
        foreach ($rows->slice(1) as $i => $row) {
            $data = [];
            foreach ($map as $index => $column) {
                $data[$column] = $row[$index] ?? null;
            }

            // Subtotal / grand total / blank rows from SAP have no item code.
            if (blank($data['commercial_invoice_no']) || blank($data['item_code'])) {
                $this->skipped++;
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
            $data['created_at'] = $now;
            $data['updated_at'] = $now;

            // keep every row with the same keys for bulk insert
            $lines[] = array_merge(array_fill_keys(array_values(SapPrimarySale::COLUMNS), null), $data);
        }

        if (!$lines) {
            $this->errors[] = 'No invoice lines found in the file.';
            return;
        }

        $invoiceNos = array_values(array_unique(array_column($lines, 'commercial_invoice_no')));

        DB::transaction(function () use ($lines, $invoiceNos) {
            foreach (array_chunk($invoiceNos, 500) as $chunk) {
                SapPrimarySale::whereIn('commercial_invoice_no', $chunk)->delete();
            }
            foreach (array_chunk($lines, 500) as $chunk) {
                SapPrimarySale::insert($chunk);
            }
        });

        $this->inserted = count($lines);
        $this->invoices = count($invoiceNos);
    }

    /** column index => DB column, by comparing normalised headings. */
    private function headerMap(array $header): array
    {
        $norm = fn ($s) => strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $s));
        $known = [];
        foreach (SapPrimarySale::COLUMNS as $heading => $column) {
            $known[$norm($heading)] = $column;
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
