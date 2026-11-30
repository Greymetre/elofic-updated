<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * User target template: Emp Code, User Name, Type + the 12 months (MM/YY) of the current
 * financial year (April → March). Same format is read back by SalesTargetUsersImport.
 */
class SalesTargetUsersTemplate implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    /** ['04/26', '05/26', … '03/27'] for the financial year that contains $date (default today). */
    public static function financialMonths(?Carbon $date = null): array
    {
        $date = $date ?: Carbon::today();
        $start = Carbon::create($date->month >= 4 ? $date->year : $date->year - 1, 4, 1);

        return collect(range(0, 11))->map(fn ($i) => $start->copy()->addMonths($i)->format('m/y'))->all();
    }

    public function array(): array
    {
        // example row – rows with an empty Emp Code are ignored by the import, so it can stay
        return [['', '', 'primary / secondary', 'Fill the target of each month (blank = not changed)']];
    }

    public function headings(): array
    {
        return array_merge(['Emp Code', 'User Name', 'Type'], self::financialMonths());
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            2 => ['font' => ['italic' => true, 'color' => ['rgb' => '808080']]],
        ];
    }
}
