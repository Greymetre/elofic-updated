<?php

namespace App\Models;

use App\Casts\VehicleSegmentArray;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SecondaryCustomer extends Model
{
    use HasFactory;

    protected $table = 'secondary_customers';

    /**
     * Records the logged-in user may see (same rules as the Mechanics /
     * Garages / Retailers / Workshops lists): a distributor only their own,
     * superadmin/Admin everything, everyone else what their team created.
     */
    public function scopeVisibleToAuth($query)
    {
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('Distributor')) {
            return $query->where('distributor_name', $user->customerid);
        }

        if ($user->hasRole('superadmin') || $user->hasRole('Admin')) {
            return $query;
        }

        return $query->whereIn('created_by', getUsersReportingToAuth());
    }

    /**
     * 'Y' = active. Anything else is inactive, including rows with no status
     * set, because the lists show those as Inactive too.
     */
    public function scopeActiveStatus($query, $status)
    {
        if ($status === 'Y') {
            return $query->where('active', 'Y');
        }

        return $query->where(function ($q) {
            $q->where('active', '!=', 'Y')->orWhereNull('active');
        });
    }

    protected $fillable = [
    'type',
    'sub_type',
    'owner_name',
    'shop_name',
    'mobile_number',
    'whatsapp_number',
    'owner_photo',
    'shop_photo',
    'vehicle_segment',
    'address_line',
    'belt_area_market_name',
    'saathi_awareness_status',
    'nistha_awareness_status',
    'opportunity_status',
    'gps_location',
    'latitude',
    'longitude',
    'is_current_location',

  
    'country_id',
    'state_id',
    'district_id',
    'city_id',
    'pincode_id',
    'beat_id',
    'distributor_name',
    'status',
    'active',
    'employee_id',
    'created_by',
    'gmap',
    'sales_exception_assignment',
    
];

protected $casts = [
    'vehicle_segment' => VehicleSegmentArray::class,
    'is_current_location' => 'boolean',
    'latitude' => 'float',
    'longitude' => 'float',
];

public function state()
{
    return $this->belongsTo(\App\Models\State::class, 'state_id');
}

public function city()
{
    return $this->belongsTo(\App\Models\City::class, 'city_id');
}

public function beat()
{
    return $this->belongsTo(\App\Models\Beat::class);
}
public function district()
{
    return $this->belongsTo(\App\Models\District::class, 'district_id');
}

public function pincode()
{
    return $this->belongsTo(\App\Models\Pincode::class, 'pincode_id');
}

public function country()
{
    return $this->belongsTo(\App\Models\Country::class, 'country_id');
}
public function distributor()
{
    return $this->belongsTo(MasterDistributor::class, 'distributor_name');
}
public function creator()
{
    return $this->belongsTo(User::class, 'created_by');
}

public function getEmployeeNamesAttribute()
{
    if (!$this->employee_id) return '';

    $ids = explode(',', $this->employee_id);

    return \App\Models\User::whereIn('id', $ids)
        ->pluck('name')
        ->map(fn($name) => \Illuminate\Support\Str::title($name))
        ->implode(', ');
}

public function orders()
{
    return $this->hasMany(\App\Models\Order::class, 'buyer_id');
}

// public function users()
// {
//     return $this->belongsToMany(User::class, 'customer_user', 'customer_id', 'user_id');
// }

}
