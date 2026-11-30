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

/** Same columns as the SAP file + "Value after discount" at the end. */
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
        return array_merge(array_keys(SapPrimarySale::COLUMNS), ['Value after discount']);
    }

    public function map($row): array
    {
        $out = [];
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

        return $out;
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
