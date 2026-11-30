<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dealer / distributor target template: Customer Code, Name, Type + the 12 months (MM/YY) of the
 * current financial year. Same format is read back by SalesTargetDealersImport.
 */
class SalesTargetDealersTemplate implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        // hint row – rows with an empty Customer Code are ignored by the import, so it can stay
        return [['', '', 'primary / secondary', 'Fill the target of each month (blank = not changed)']];
    }

    public function headings(): array
    {
        return array_merge(['Customer Code', 'Name', 'Type'], SalesTargetUsersTemplate::financialMonths());
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            2 => ['font' => ['italic' => true, 'color' => ['rgb' => '808080']]],
        ];
    }
}
