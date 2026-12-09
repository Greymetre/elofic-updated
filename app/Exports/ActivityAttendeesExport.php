<?php

namespace App\Exports;

use App\Models\ActivityAttendee;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ActivityAttendeesExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return ActivityAttendee::select(
            'id',
            'activity_id',
            'person_name',
            'contact_no',
            'address',
            'remarks',
            'created_at'
        )
        ->when(isDistributorUser(), fn ($q) => $q->whereIn('activity_id', \App\Models\PromotionalActivity::visibleToDistributor()->select('id')))
        ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Activity ID',
            'Person Name',
            'Contact No',
            'Address',
            'Remarks',
            'Created At'
        ];
    }
}