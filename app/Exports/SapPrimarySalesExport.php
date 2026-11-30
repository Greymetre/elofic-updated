<?php

namespace App\Exports;

use App\Models\SapPrimarySale;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * System ID + same columns as the SAP file + "Value after discount" + "Delete (Y/N)".
 * The file can be re-imported: put Y in "Delete (Y/N)" to delete that line,
 * or change values to update it.
 */
class SapPrimarySalesExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(private Builder $query)
    {
    }

    public function query()
    {
        return $this->query->orderBy('posting_date')->orderBy('commercial_invoice_no')->orderBy('id');
    }

    public function headings(): array
    {
        return array_merge(
            [SapPrimarySale::ID_HEADING],
            array_keys(SapPrimarySale::COLUMNS),
            ['Value after discount', SapPrimarySale::DELETE_HEADING]
        );
    }

    public function map($row): array
    {
        $out = [SapPrimarySale::formatLineId($row->id)];
        foreach (SapPrimarySale::COLUMNS as $column) {
            $value = $row->{$column};
            if (in_array($column, SapPrimarySale::DATE_COLUMNS, true)) {
                $value = $value ? $value->format('d.m.Y') : '';
            } elseif (in_array($column, SapPrimarySale::NUMBER_COLUMNS, true)) {
                $value = (float) $value;
            }
            $out[] = $value;
        }
        $out[] = (float) $row->value_after_discount;
        $out[] = 'N';

        return $out;
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
