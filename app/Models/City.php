<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class City extends Model
{
    use HasFactory;

    protected $table = 'cities';

    protected $fillable = [ 'active', 'city_name', 'district_id', 'created_by', 'updated_by', 'state_id', 'deleted_at', 'grade', 'created_at', 'updated_at'];

    public function createdbyname()
    {
        return $this->belongsTo('App\Models\User', 'created_by', 'id')->select('id','name');
    }
    public function districtname()
    {
        return $this->belongsTo('App\Models\District', 'district_id', 'id')->select('id','district_name','state_id');
    }
    public function assignusers()
    {
        return $this->belongsTo('App\Models\UserCityAssign', 'id', 'city_id')->select('city_id','userid','reportingid');
    }
    /**
     * Business records that point at this city or one of its pincodes, as label => count.
     * Its pincodes and employee assignments are not listed: they are removed with the city.
     */
    public function usage(): array
    {
        $cityIds = [$this->id];
        $pincodeIds = Pincode::where('city_id', $this->id)->pluck('id')->all();
        // Some columns hold the city name, or a comma separated list, instead of one id. The name only
        // counts when no other city shares it, so a duplicate entry can still be deleted.
        $sharedName = static::where('city_name', $this->city_name)->whereKeyNot($this->id)->exists();
        $cityTexts = $sharedName ? [(string) $this->id] : [(string) $this->id, (string) $this->city_name];

        $sources = [
            ['addresses', 'addresses', ['city_id' => $cityIds, 'pincode_id' => $pincodeIds], []],
            ['shipping addresses', 'shipping_addresses', ['city_id' => $cityIds, 'pincode_id' => $pincodeIds], []],
            ['customers', 'secondary_customers', ['city_id' => $cityIds, 'pincode_id' => $pincodeIds], []],
            ['distributors', 'master_distributors', [
                'city_id' => $cityIds, 'shipping_city_id' => $cityIds,
                'pincode_id' => $pincodeIds, 'shipping_pincode_id' => $pincodeIds,
            ], ['billing_city', 'shipping_city']],
            ['beats', 'beats', [], ['city_id']],
            ['tour details', 'tour_details', ['city_id' => $cityIds, 'visited_cityid' => $cityIds], []],
            ['tour plans', 'tour_programmes', [], ['town']],
            ['end users', 'end_users', ['city_id' => $cityIds, 'customer_pindcode' => $pincodeIds], []],
            ['expenses', 'expenses', ['city_id' => $cityIds], []],
            ['dealer appointments', 'dealer_appointments', [], ['city']],
            ['MSP activities', 'msp_activity_cities', ['city_id' => $cityIds], []],
        ];

        $usage = [];
        foreach ($sources as [$label, $table, $idColumns, $textColumns]) {
            $columns = Schema::getColumnListing($table); // empty when the table does not exist
            $idColumns = array_filter(array_intersect_key($idColumns, array_flip($columns)));
            $textColumns = array_intersect($textColumns, $columns);
            if (! $idColumns && ! $textColumns) {
                continue;
            }

            $count = DB::table($table)->where(function ($query) use ($idColumns, $textColumns, $cityTexts) {
                foreach ($idColumns as $column => $ids) {
                    $query->orWhereIn($column, $ids);
                }
                foreach ($textColumns as $column) {
                    foreach ($cityTexts as $text) {
                        $query->orWhereRaw("FIND_IN_SET(?, `{$column}`)", [$text]);
                    }
                }
            })->count();

            if ($count) {
                $usage[$label] = $count;
            }
        }

        return $usage;
    }

    public function statename()
    {
        return $this->belongsTo('App\Models\State', 'state_id', 'id')->select('id','state_name','country_id');
    }
}
