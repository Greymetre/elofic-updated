<?php

use App\Models\Attachment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
// use Mail;
use Illuminate\Support\Facades\Storage;
// use Image;
use App\Models\User;
use App\Models\Customers;
use App\Models\UserActivity;
use App\Models\UserLiveLocation;
use Illuminate\Support\Facades\File;
use App\Models\Notification;
use App\Models\Wallet;
use App\Models\WalletDetail;
use App\Models\Sales;
use App\Models\SalesDetails;
use App\Models\Settings;
use App\Models\SchemeHeader;
use App\Models\Coupons;
use App\Models\Holiday;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Payment;
use App\Models\Pincode;
use App\Models\ComplaintTimeline;
use App\Models\LeadNotification;
use App\Models\OpeningStock;
use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use App\Models\MasterDistributor;
use App\Models\SecondaryCustomer;

if (! function_exists('sendmessage')) {
    function sendmessage($data, $mobile)
    {
        $message = urldecode('Your OTP ' . $data . ' for TRIDENT TEXTILE app generated on ' . Carbon::now('Asia/Kolkata')->format('Y-m-d H:i:s'));
        $postData = array(
            'authkey' => '816d984a2eec5f3f1b72d0aef4f6b236',
            'mobiles' => $mobile,
            'message' => $message,
            'sender' => 'TRITXT',
            'route' => 'B'
        );
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => 'http://smsservice.imast.in/api/send_http.php',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        $output = curl_exec($ch);
        if (curl_errno($ch)) {
            return 'error:' . curl_error($ch);
        }
        curl_close($ch);
        return $output = array('error' => '0');
    }
}
if (! function_exists('sendNotification')) {
    function sendNotification($userid, $data)
    {
        return SendPushNotification(
            $userid,
            $data['body'] ?? '',
            $data['model'] ?? 'general',
            $data['model_id'] ?? null,
            $data['title'] ?? 'FieldKonnect',
            $data['customer_id'] ?? null
        );
    }
}
if (! function_exists('receiverNotification')) {
    function receiverNotification($data, $receiver_id)
    {
        return SendPushNotification(
            $receiver_id,
            $data['body'] ?? $data['message'] ?? '',
            $data['model'] ?? 'general',
            $data['model_id'] ?? null,
            $data['title'] ?? 'FieldKonnect',
            $data['customer_id'] ?? null
        );
    }
}

if (! function_exists('fileupload')) {
    function fileupload($image = '', $path = 'default', $filename = '')
    {
        $filename = $filename . date('ymdHis') . '.' . $image->getClientOriginalExtension();
        $destinationPath = public_path('uploads/' . $path);

        // Ensure the directory exists
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }
        $image->move($destinationPath, $filename);

        // Return the relative URL to access the uploaded file
        return url('/public/uploads/' . $path . '/' . $filename);
    }
}
if (! function_exists('uploadedImageUrl')) {
    /**
     * URL of an image saved by fileupload(), or '' when there is none.
     * New uploads are stored as a full URL, older rows as a path inside public/uploads.
     */
    function uploadedImageUrl($image): string
    {
        $image = trim((string) $image);
        if ($image === '' || preg_match('#^https?://#i', $image)) {
            return $image;
        }
        return is_file(public_path('uploads/' . $image)) ? url('public/uploads/' . $image) : '';
    }
}
if (! function_exists('base64tofile')) {
    function base64tofile($image = '', $path = '', $filename = '')
    {
        $image = str_replace('data:image/png;base64,', '', $image);
        $image = str_replace('""', '', $image);
        $image = str_replace(' ', '+', $image);
        $filename = $filename . date('ymdHis') . '.jpg';
        $image = base64_decode($image);
        $filepath =  Storage::disk('public')->put($path, $image);
        return $filepath;
        // if(Storage::disk('uploads')->exists($path.$filename)) {
        //     Storage::disk('uploads')->delete($path.$filename);
        // }
        // Storage::disk('uploads')->put($path.$filename, $image);
        // Storage::disk('uploads')->setVisibility($path.$filename, 'public');
        // return $path.$filename;

        // $url = Storage::disk('uploads')->url($path.$filename);
        // //return $url;
        // return url('/').str_replace('storage/', 'public/uploads/', $url);
    }
}

if (! function_exists('autoIncrementId')) {
    function autoIncrementId($tableName, $primaryColumn)
    {
        $model_name = '\\App\\Models\\' . $tableName;
        $model = new $model_name;
        $primaryId = $model->max($primaryColumn);
        if (!empty($primaryId)) {
            return $primaryId + 1;
        }
        return 1;
    }
}

if (!function_exists('getHierarchyLevel')) {
    function getHierarchyLevel($target_user_id, $auth_user_id = null)
    {
        if (empty($auth_user_id)) {
            $auth_user_id = Auth::user()->id ?? null;
        }

        if (!$auth_user_id || $target_user_id == $auth_user_id) {
            return 0;
        }

        $level = 0;
        $current_id = $target_user_id;
        $max_depth = 25;

        while ($level < $max_depth) {
            $user = User::select('reportingid')
                        ->where('id', $current_id)
                        ->where('active', 'Y')
                        ->first();

            if (!$user || empty($user->reportingid)) {
                return -1;
            }

            if ($user->reportingid == $auth_user_id) {
                return $level + 1;
            }

            $current_id = $user->reportingid;
            $level++;
        }

        return -1;
    }
}

if (! function_exists('numberFormat')) {
    function numberFormat($number, $point)
    {
        return number_format($number, $point);
    }
}

if (! function_exists('trimReplace')) {
    function trimReplace($strings)
    {
        return trim(preg_replace("/[^a-zA-Z0-9%\/\s]/", "", $strings));
    }
}
if (! function_exists('showdateformat')) {
    function showdateformat($date)
    {
        return Carbon::parse($date)->format('M,d Y');
    }
}

if (! function_exists('showdtimeformat')) {
    function showdtimeformat($time)
    {
        return Carbon::parse(strtotime($time))->format('H:i A');
    }
}

if (! function_exists('showdatetimeformat')) {
    function showdatetimeformat($date)
    {
        return Carbon::parse($date)->format('d-M-y h:i A');
    }
}
if (! function_exists('getcurentDateTime')) {
    function getcurentDateTime()
    {
        return Carbon::now('Asia/Kolkata');
    }
}
if (! function_exists('getcurentDate')) {
    function getcurentDate()
    {
        return Carbon::now('Asia/Kolkata')->format('Y-m-d');
    }
}
if (! function_exists('getcurentTime')) {
    function getcurentTime()
    {
        return Carbon::now('Asia/Kolkata')->format('H:i');
    }
}
if (! function_exists('stringtodate')) {
    function stringtodate($date)
    {
        return date("Y-m-d", strtotime($date));
    }
}

if (! function_exists('teamusers')) {
    function teamusers($user)
    {
        $users = TeamUser::whereHas('teams', function ($query) use ($user) {
            $query->where('manager_id', $user);
            $query->orWhere('leader_id', $user);
        })->orWhere('user_id', $user)->pluck('user_id');

        return $users->push($user)->unique();
    }
}
// if (! function_exists('distance')) {
//     function distance($latitude, $longitude, $customer_id)
//     {
//         $data =  Customers::where('id', '=', $customer_id)
//             ->whereNotNull('latitude')
//             ->whereNotNull('longitude')
//             ->select('latitude', 'longitude', DB::raw('( 6367 * acos( cos( radians(' . $latitude . ') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(' . $longitude . ') ) + sin( radians(' . $latitude . ') ) * sin( radians( latitude ) ) ) ) AS distance'))
//             ->first();
//         return isset($data['distance']) ? round($data['distance'], 2) : '';
//     }
// }


if (! function_exists('distance')) {
function distance($userLatitude, $userLongitude, $entityId, $entityType = 'customer')
    {
        if (empty($userLatitude) || empty($userLongitude) || empty($entityId)) {
            return '';
        }

        switch ($entityType) {
            case 'distributor':
                $query = MasterDistributor::where('id', $entityId)
                    ->whereNotNull('gps_location');

                $data = $query->select(
                    DB::raw("
                        SUBSTRING_INDEX(gps_location, ',', 1) AS latitude,
                        SUBSTRING_INDEX(gps_location, ',', -1) AS longitude,
                        (6371 * acos(
                            cos(radians($userLatitude)) *
                            cos(radians(SUBSTRING_INDEX(gps_location, ',', 1))) *
                            cos(radians(SUBSTRING_INDEX(gps_location, ',', -1)) - radians($userLongitude)) +
                            sin(radians($userLatitude)) *
                            sin(radians(SUBSTRING_INDEX(gps_location, ',', 1)))
                        )) AS distance
                    ")
                )->first();

                break;

            case 'secondary_customer':
                // Handle gps_location field (assuming it's stored as "latitude,longitude" string)
                $query = SecondaryCustomer::where('id', $entityId)
                    ->whereNotNull('gps_location');

                $data = $query->select(
                    DB::raw("
                        SUBSTRING_INDEX(gps_location, ',', 1) AS latitude,
                        SUBSTRING_INDEX(gps_location, ',', -1) AS longitude,
                        (6371 * acos(
                            cos(radians($userLatitude)) *
                            cos(radians(SUBSTRING_INDEX(gps_location, ',', 1))) *
                            cos(radians(SUBSTRING_INDEX(gps_location, ',', -1)) - radians($userLongitude)) +
                            sin(radians($userLatitude)) *
                            sin(radians(SUBSTRING_INDEX(gps_location, ',', 1)))
                        )) AS distance
                    ")
                )->first();

                break;

            case 'customer':
            default:
                $data = Customers::where('id', $entityId)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->select(
                        'latitude',
                        'longitude',
                        DB::raw("
                            (6371 * acos(
                                cos(radians($userLatitude)) * 
                                cos(radians(latitude)) * 
                                cos(radians(longitude) - radians($userLongitude)) + 
                                sin(radians($userLatitude)) * 
                                sin(radians(latitude))
                            )) AS distance
                        ")
                    )
                    ->first();
                break;
        }

        return isset($data->distance) ? round($data->distance, 2) : '';
    }
}



if (! function_exists('amountConversion')) {
    function amountConversion($amount)
    {
        $final = '';
        switch (true) {
            case ($amount >= 1000 && $amount <= 100000):
                $final = ($amount / 1000) . 'K';
                break;
            case ($amount > 100000):
                $final = ($amount / 100000) . 'L';
                break;
            default:
                $final = $amount;
        }
        return (string)$final;
    }
}
if (! function_exists('submitUserActivity')) {
    function submitUserActivity($data)
    {
        // $address = getLatLongToAddress($data['latitude'] , $data['longitude']);
        // return UserActivity::insert([
        //     "active"   =>  "Y",
        //     "userid" => isset($data['userid']) ? $data['userid'] : $data['user_id'] ,
        //     "customerid" => isset($data['customer_id']) ? $data['customer_id'] : null ,
        //     'latitude' => isset($data['latitude']) ? $data['latitude'] : null ,
        //     'longitude' => isset($data['longitude']) ? $data['longitude'] : null ,
        //     'time' => isset($data['time']) ? date('Y-m-d H:i:s',strtotime($data['time'])) : date('Y-m-d H:i:s') ,
        //     // 'address' => isset($address) ? $address : '' ,
        //     'address' => '',
        //     'description' => isset($data['description']) ? $data['description'] : '' ,
        //     'type' => isset($data['type']) ? $data['type'] : '' ,
        //     'created_at' => date('Y-m-d H:i:s')

        // ]);

        $address = getLatLongToAddress($data['latitude'], $data['longitude']);

        return UserActivity::insert([
            "active"   =>  "Y",
            "userid" => isset($data['userid']) ? $data['userid'] : $data['user_id'],
            "customerid" => isset($data['customer_id']) ? $data['customer_id'] : null,
            'latitude' => isset($data['latitude']) ? $data['latitude'] : null,
            'longitude' => isset($data['longitude']) ? $data['longitude'] : null,
            //'time' => isset($data['time']) ? date('Y-m-d H:i:s',strtotime($data['time'])) : date('Y-m-d H:i:s') ,
            'address' => isset($address) ? $address : '',
            //'address' => '',
            //'description' => isset($data['description']) ? $data['description'] : '' ,
            //'type' => isset($data['type']) ? $data['type'] : '' ,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
if (! function_exists('getLatLongToAddress')) {
    function getLatLongToAddress($latitude, $longitude)
    {
        // $curl = curl_init();
        // curl_setopt_array($curl, [
        //     CURLOPT_URL => "https://nominatim.openstreetmap.org/search?q=".$latitude.",".$longitude."&format=json&polygon=1",
        //     CURLOPT_RETURNTRANSFER => true,
        //     CURLOPT_ENCODING => "", // Allow all encodings
        //     CURLOPT_MAXREDIRS => 10, // Maximum number of redirects
        //     CURLOPT_TIMEOUT => 30, // Timeout after 30 seconds
        //     CURLOPT_FOLLOWLOCATION => true, // Follow redirects
        //     CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        //     CURLOPT_CUSTOMREQUEST => "GET", // Use GET request
        //     CURLOPT_HTTPHEADER => [
        //         "accept: application/json",
        //         "accept-language: en-GB,en-US;q=0.9,en;q=0.8",
        //         "app-lang: en",
        //         "authorization: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJlbWFpbCI6Im1vdG9yZnJlbnp5NUB3ZWIuZGUiLCJhY2NvdW50TmFtZSI6IkFydHVyX0FydHVyIiwiaWQiOiI3MjI1NTMwODIwIiwiZmlyZWJhc2VJZCI6IkNlSnBpNHFUeTRYUW5yTGh4cjlwZ1BpZUx3ajIiLCJsb2dpbldpdGhPdGhlciI6MTAsInVzZXJUeXBlIjoyODUsImxhbmd1YWdlIjoiZGUiLCJwb2xpY2llcyI6eyJpc1Rlcm1zVmVyc2lvbiI6dHJ1ZSwiaXNDb29raWVWZXJzaW9uIjp0cnVlLCJpc1ByaXZhY3lWZXJzaW9uIjp0cnVlfSwiaWF0IjoxNzI4NTY1NzE0fQ.oNENMRoOEy3R48GmKPkYYUOFJNVapD7S8N4xDSrIXho",
        //         "origin: http://localhost:4200",
        //         "priority: u=1, i",
        //         "referer: http://localhost:4200/",
        //         'sec-ch-ua: "Google Chrome";v="129", "Not=A?Brand";v="8", "Chromium";v="129"',
        //         'sec-ch-ua-mobile: ?0',
        //         'sec-ch-ua-platform: "Linux"',
        //         'sec-fetch-dest: empty',
        //         'sec-fetch-mode: cors',
        //         'sec-fetch-site: cross-site',
        //         'user-agent: Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36'
        //     ],
        // ]);

        // // Execute the request and get the response
        // $json = curl_exec($curl);

        // $results = json_decode($json, true);
        // if (!empty($results)) {
        //     $addressline = $results[0]['display_name'];
        // }
        // return $addressline;
        // $addressline = UserLiveLocation::where('latitude','=',$latitude)->where('longitude','=',$longitude)->whereNotNull('address')->pluck('address')->first();

        // if(empty($addressline))
        // {
        //     $queryString = http_build_query([
        //       'access_key' => 'd342b3255ee297b500728db66a690965',
        //       'query' => "$latitude,$longitude",
        //       'output' => 'json',
        //       'limit' => 1,
        //     ]);

        //     $ch = curl_init(sprintf('%s?%s', 'http://api.positionstack.com/v1/reverse', $queryString));
        //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        //     $json = curl_exec($ch);
        //     curl_close($ch);
        //     $results = json_decode($json, true);
        //     if(!empty($results['data']))
        //     {
        //         $addressline = $results['data'][0]['name'].', '.$results['data'][0]['county'].', '.$results['data'][0]['region'].', '.$results['data'][0]['postal_code'];

        //     }
        // }
        $addressline = '';
        $queryString = http_build_query([
            //   'access_key' => 'd342b3255ee297b500728db66a690965',
            // 'access_key' => 'cb11435aa9960016039084830621463b',
            'access_key' => 'e727778f743ed01f73374ab767583009',

            'query' => "$longitude,$latitude", // longitude first
            'output' => 'json',
            'limit' => 1,
        ]);

        $ch = curl_init(sprintf('%s?%s', 'http://api.positionstack.com/v1/reverse', $queryString));

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $json = curl_exec($ch);
        curl_close($ch);
        $results = json_decode($json, true);
        if (!empty($results['data'])) {
            // $addressline = $results['data'][0]['name'].', '.$results['data'][0]['county'].', '.$results['data'][0]['region'].', '.$results['data'][0]['postal_code'];
            $addressline = $results['data'][0]['label'];
        }
        return $addressline;
    }
}
if (! function_exists('getLatLongToCity')) {
    function getLatLongToCity($latitude, $longitude)
    {
        $addressline = '';
        $queryString = http_build_query([
            //   'access_key' => 'd342b3255ee297b500728db66a690965',
            // 'access_key' => 'cb11435aa9960016039084830621463b',
                'access_key' =>  'e727778f743ed01f73374ab767583009',
            'query' => "$latitude,$longitude",
            'output' => 'json',
            'limit' => 1,
        ]);

        $ch = curl_init(sprintf('%s?%s', 'http://api.positionstack.com/v1/reverse', $queryString));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $json = curl_exec($ch);
        curl_close($ch);
        $results = json_decode($json, true);
        if (!empty($results['data'])) {
            $addressline = $results['data'][0] ? $results['data'][0]['county'] : '';
        }
        return $addressline;
    }
}

if (! function_exists('getEntityCityName')) {
    /**
     * City name for the new customer models – SecondaryCustomer keeps a city_id,
     * MasterDistributor keeps billing_city (either a city id or a plain name).
     */
    function getEntityCityName($entity, $default = '-')
    {
        if (!$entity) {
            return $default;
        }

        if ($entity instanceof \App\Models\MasterDistributor) {
            return $entity->billing_city_export_name ?: $default;
        }

        return $entity->city?->city_name ?: $default;
    }
}

function logActivity($module, $moduleId, $action, $actionType = null, $old = null, $new = null, $type = null)
{
     \App\Models\ActivityLog::create([
        'module' => $module,
        'module_id' => $moduleId,
        'action' => $action,
        'action_type' => $actionType,
        'old_values' => $old,
        'new_values' => $new,
        'performed_by' => \Auth::id(),
        'customer_type' => $type,
        'ip' => request()->ip(),
        'user_agent' => request()->userAgent(),
    ]);
}


if (! function_exists('getUsersReportingToAuth')) {
    function getUsersReportingToAuth($userid = '')
    {
        $userid = !empty($userid) ? $userid : Auth::user()->id;
        $userinfo = User::where('id', '=', $userid)->first();

        $all_users = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('id', config('constants.customer_roles'));
        })->where('active', 'Y')->get();

        // if(!$userinfo->hasRole('superadmin') && !$userinfo->hasRole('Admin'))
        // {
        //     $all_ids_array = array($userid);
        //     $test = getAllChild(array($userid), $all_users);
        //     while(count($test) > 0){
        //         $all_ids_array = array_merge($all_ids_array, $test);
        //         $test = getAllChild($test, $all_users);
        //     }
        // }else{
        //     $all_ids_array = User::pluck('id')->toArray();
        // }

        if (!$userinfo->hasRole('superadmin') && !$userinfo->hasRole('Admin') && !$userinfo->hasRole('subAdmin') && !$userinfo->hasRole('CRM') && !$userinfo->hasRole('HR_Admin') && !$userinfo->hasRole('HO_Account')  && !$userinfo->hasRole('Sub_Support') && !$userinfo->hasRole('Accounts Order') && !$userinfo->hasRole('Service Admin') && !$userinfo->hasRole('All Customers') && !$userinfo->hasRole('Sub billing') && !$userinfo->hasRole('Sales Admin') && !$userinfo->hasRole('Marketing_Admin') && !$userinfo->hasRole('MIS_ADMIN') && !$userinfo->hasRole('Marketing Team') && !$userinfo->hasRole('Data_Crm')) {
            $all_ids_array = array($userid);
            $test = getAllChild(array($userid), $all_users);
            while (count($test) > 0) {
                $all_ids_array = array_merge($all_ids_array, $test);
                $test = getAllChild($test, $all_users);
            }
        } elseif ($userinfo->hasRole('Accounts Order') || $userinfo->hasRole('Marketing Team')) {
            $branches = explode(',', $userinfo->branch_show);
            $all_ids_array = User::where('active', 'Y')
                ->where(function ($query) use ($branches) {
                    foreach ($branches as $branch) {
                        $query->orWhereRaw("FIND_IN_SET(?, branch_id)", [$branch]);
                    }
                })
                ->pluck('id')
                ->toArray();
            $test = getAllChild(array($userid), $all_users);
            while (count($test) > 0) {
                $all_ids_array = array_merge($all_ids_array, $test);
                $test = getAllChild($test, $all_users);
            }
        } else {
            $all_ids_array = User::whereDoesntHave('roles', function ($query) {
                $query->whereIn('id', config('constants.customer_roles'));
            })->where('active', 'Y')->pluck('id')->toArray();
        }

        if ($userinfo->id == '41012') {
            $all_ids_array =  User::whereHas('roles', function ($query) {
                $query->where('id', 34);
            })->pluck('id')->toArray();
        }

        return $all_ids_array;
    }
}

if (! function_exists('insertSales')) {
    function insertSales($data)
    {
        $data = $data->map(function ($item) {
            $orderId = data_get($item, 'order_id');
            $order = $orderId ? Order::find($orderId) : null;

            if ($order) {
                // Never trust swapped/legacy hidden form values. The order is
                // the authoritative source for both parties.
                $item['buyer_id'] = $order->buyer_id;
                $item['seller_id'] = $order->seller_id;
                $item['buyer_type'] = strtoupper((string) $order->customer_type) === 'DISTRIBUTOR'
                    ? 'MASTER_DISTRIBUTOR'
                    : 'SECONDARY_CUSTOMER';
                $item['seller_type'] = strtoupper((string) $order->seller_type) === 'RETAILER'
                    ? 'SECONDARY_CUSTOMER'
                    : 'MASTER_DISTRIBUTOR';
            }

            return $item;
        });

        $sallers = $data->pluck('seller_id');
        $buyers = $data->pluck('buyer_id');
        $order_ids = $data->pluck('order_id');
        $existsales = Sales::whereIn('seller_id', $sallers)->whereIn('buyer_id', $buyers)->whereIn('order_id', $order_ids)->select('buyer_id', 'seller_id', 'sales_no', 'invoice_no', 'grand_total', 'invoice_date')->get();
        $sales = collect([]);
        $saledetails = collect([]);

        $data->filter(function ($item, $key) use ($existsales, $sales, $saledetails) {
            $item['sales_no'] = uniqueSalesNo($item['invoice_no'], $item['seller_id'], fiscalYear($item['invoice_date']));
            if (!$existsales->contains('sales_no', $item['sales_no'])) {
                $sales->push([
                    'buyer_id' => isset($item['buyer_id']) ? $item['buyer_id'] : null,
                    'buyer_type' => isset($item['buyer_type']) ? $item['buyer_type'] : null,
                    'seller_id' => isset($item['seller_id']) ? $item['seller_id'] : null,
                    'seller_type' => isset($item['seller_type']) ? $item['seller_type'] : null,
                    'order_id' => isset($item['order_id']) ? $item['order_id'] : null,
                    'total_qty' => isset($item['total_qty']) ? $item['total_qty'] : 0,
                    'shipped_qty' => isset($item['shipped_qty']) ? $item['shipped_qty'] : 0,
                    'orderno' => isset($item['orderno']) ? $item['orderno'] : null,
                    'invoice_no' => isset($item['invoice_no']) ? $item['invoice_no'] : null,
                    'invoice_date' => isset($item['invoice_date']) ? $item['invoice_date'] : null,
                    'transport_details' => isset($item['transport_details']) ? $item['transport_details'] : null,
                    'total_gst' => isset($item['total_gst']) ? $item['total_gst'] : 0,
                    'sub_total' => isset($item['sub_total']) ? $item['sub_total'] : 0.00,
                    'grand_total' => isset($item['grand_total']) ? $item['grand_total'] : 0.00,
                    'description' => isset($item['description']) ? $item['description'] : '',
                    'lr_no' =>  isset($item['lr_no']) ? $item['lr_no'] : null,
                    'dispatch_date' =>  isset($item['dispatch_date']) ? $item['dispatch_date'] : null,
                    // 'status_id' => isset($item['status_id']) ? $item['status_id'] : 6 ,
                    'status_id' => isset($item['status_id']) ? $item['status_id'] : null,
                    'fiscal_year' => fiscalYear($item['invoice_date']),
                    'sales_no' => isset($item['sales_no']) ? $item['sales_no'] : null,
                    'active' => 'Y',
                    'created_at' => getcurentDateTime(),
                    'created_by' => Auth::user()->id,
                ]);
                if (!empty($item['saledetail'])) {
                    foreach ($item['saledetail'] as $key => $rows) {
                        $saledetails->push([
                            'sales_no' => isset($item['sales_no']) ? $item['sales_no'] : null,
                            'active' => 'Y',
                            'product_id' => isset($rows['product_id']) ? $rows['product_id'] : null,
                            'product_detail_id' => isset($rows['product_detail_id']) ? $rows['product_detail_id'] : null,
                            'quantity' => isset($rows['quantity']) ? $rows['quantity'] : 0,
                            'shipped_qty' => isset($rows['shipped_qty']) ? $rows['shipped_qty'] : 0,
                            'price' => isset($rows['price']) ? $rows['price'] : 0.00,
                            'tax_amount' => isset($rows['tax_amount']) ? $rows['tax_amount'] : 0.00,
                            'line_total' => isset($rows['line_total']) ? $rows['line_total'] : 0.00,
                            // 'status_id' => '6',
                            'status_id' => null,
                            'created_at' => getcurentDateTime(),
                        ]);
                    }
                }
                $existsales->push([
                    'buyer_id' => isset($item['buyer_id']) ? $item['buyer_id'] : null,
                    'seller_id' => isset($item['seller_id']) ? $item['seller_id'] : null,
                    'invoice_no' => isset($item['invoice_no']) ? $item['invoice_no'] : null,
                    'invoice_date' => isset($item['invoice_date']) ? $item['invoice_date'] : null,
                    'grand_total' => isset($item['grand_total']) ? $item['grand_total'] : 0.00,
                    'sales_no' => isset($item['sales_no']) ? $item['sales_no'] : null,
                ]);
                return $item;
            }
        });
        if ($sales->isNotEmpty()) {
            Sales::insert($sales->toArray());
            checkValidScheme($sales);
        }
        if ($saledetails->isNotEmpty()) {
            $sales_no = $saledetails->pluck('sales_no');
            $sales_id = Sales::whereIn('sales_no', $sales_no)->select('id', 'sales_no', 'seller_id', 'grand_total', 'invoice_date', 'invoice_no', 'created_by')->get();
            $finalsaledetails = $saledetails->map(function ($item, $key) use ($sales_id) {
                $item['sales_id'] = $sales_id->where('sales_no', $item['sales_no'])->pluck('id')->first();
                unset($item['sales_no']);
                return $item;
            });
            SalesDetails::insert($finalsaledetails->toArray());

            $stocks = $finalsaledetails->map(function ($item, $key) use ($sales_id) {
                $sales = $sales_id->where('id', $item['sales_id'])->first();
                $item['grand_total'] = isset($sales['grand_total']) ? $sales['grand_total'] : 0.00;
                $item['invoice_date'] = isset($sales['invoice_date']) ? $sales['invoice_date'] : null;
                $item['customer_id'] = isset($sales['seller_id']) ? $sales['seller_id'] : null;
                $item['invoice_no'] = isset($sales['invoice_no']) ? $sales['invoice_no'] : null;
                $item['created_by'] = isset($sales['created_by']) ? $sales['created_by'] : null;
                $item['stock_type'] = 'Dr';
                $item['description'] = '';
                $item['purchase_price'] = $item['price'];
                $item['selling_price'] = 0.00;
                unset($item['price'], $item['shipped_qty']);
                return $item;
            });
            //debitStockEntry($stocks);
        }
        if ($sales->count() == 1) {
            $sales_id = Sales::where('sales_no', $sales->pluck('sales_no')->first())->pluck('id')->first();
        } else {
            $sales_id = null;
        }
        return $response = array('status' => 'success', 'message' => 'Sales Insert Successfully', 'sales_id' => $sales_id);
    }
}
if (! function_exists('couponScans')) {
    function couponScans($data)
    {
        $customer_id = $data->pluck('customer_id');
        $couponcodes = $data->pluck('coupon_code');

        $customers = Customers::whereIn('id', $customer_id)->select('id', 'customertype')->get();
        $existcodes = Wallet::whereIn('coupon_code', $couponcodes)
            ->select('id', 'coupon_code', 'customer_id', 'invoice_no', 'invoice_date', 'invoice_amount', 'active', 'transaction_at')
            ->get();
        $coupons = Coupons::where('active', '=', 'Y')->whereIn('coupon', $couponcodes)->select('coupon', 'expiry_date', 'product_id', 'points')->get();
        $sales = collect([]);
        $scheme = SchemeHeader::where('start_date', '<=', date("Y-m-d"))
            ->where('end_date', '>=', date("Y-m-d"))
            ->where('active', '=', 'Y')
            ->where('scheme_type', '=', 'couponCode')->first();
        if (!empty($scheme)) {
            $responsedata = $data->filter(function ($item, $key) use ($existcodes, $sales, $coupons, $scheme) {
                $scandate = getcurentDateTime();
                if (!$existcodes->contains('coupon_code', $item['coupon_code']) && $coupons->contains('coupon_code', $item['coupon_code'])) {
                    $getcoupons = $coupons->where('coupon', $item['coupon_code']);

                    $schemedetails = $scheme['schemedetails']->first();
                    $sales->push([
                        'active' => 'Y',
                        'customer_id' => isset($item['customer_id']) ? $item['customer_id'] : null,
                        'scheme_id' => $scheme['id'],
                        'schemedetail_id' => $schemedetails['id'],
                        'points' => isset($getcoupons['points']) ? $getcoupons['points'] : 0,
                        'point_type' => 'CP',
                        'transaction_type' => 'Cr',
                        'coupon_code' => isset($item['coupon_code']) ? $item['coupon_code'] : null,
                        'invoice_no' => isset($getcoupons['invoice_no']) ? $getcoupons['invoice_no'] : null,
                        'invoice_date' => isset($getcoupons['invoice_date']) ? $getcoupons['invoice_date'] : null,
                        'invoice_amount' => 0.00,
                        'transaction_at' => $scandate,
                        'created_at' => $scandate,
                    ]);
                    $item['status_id'] =  25;
                    return $item;
                } else if ($coupons->contains('coupon', $item['coupon_code'])) {
                    $item['status_id'] =  24;
                    return $item;
                }
            });
        } else {
            return $response = array('status' => 'error', 'message' => 'Scheme Not Found');
        }
        if ($sales->isNotEmpty()) {
            Wallet::insert($sales->toArray());
            return $response = array('status' => 'success', 'message' => 'Coupons Scan Successfully');
        }
        return $response = array('status' => 'error', 'message' => 'Error In Coupon Scan');
    }
}

if (! function_exists('checkValidScheme')) {
    function checkValidScheme($sales)
    {
        $sales_nos = $sales->pluck('sales_no');
        $saleSettings = Settings::where('module', '=', 'sales')->select('key_name', 'value')->get();
        $insertedSales = Sales::whereIn('sales_no', $sales_nos)->select('id', 'grand_total', 'buyer_id', 'seller_id', 'invoice_date', 'invoice_no')->get();
        $schemes = SchemeHeader::where(function ($query) {
            $query->where('active', '=', 'Y');
        })
            ->select('id', 'scheme_name', 'start_date', 'end_date', 'scheme_type', 'point_value')->get();
        $transection = collect([]);
        $insertedSales->map(function ($item, $key) use ($schemes, $transection, $saleSettings) {

            $datafilter = $schemes->filter(function ($scheme) use ($item, $saleSettings, $transection) {
                $saleSchemesum = Sales::whereDate('invoice_date', '>=', date('Y-m-d', strtotime($scheme['start_date'])))->where('buyer_id', $item['buyer_id'])->whereDate('invoice_date', '<=', date('Y-m-d', strtotime($scheme['end_date'])))->sum('grand_total');
                $saleSchemesum = ($saleSchemesum == 0) ? 1 : $saleSchemesum;
                $schemedetails = $scheme['schemedetails'];
                $schemedetails = $schemedetails->where('minimum', '<=', intval($saleSchemesum))->where('maximum', '>=', intval($saleSchemesum))->first();
                $point_type = 'PP';
                if (date('Y-m-d', strtotime($item['invoice_date'])) >= date('Y-m-d', strtotime($scheme['start_date'])) &&  date('Y-m-d', strtotime($item['invoice_date'])) <= date('Y-m-d', strtotime($scheme['end_date'])) && !empty($schemedetails)) {
                    $transection->push([
                        'customer_id' => $item['buyer_id'],
                        'scheme_id' => $scheme['id'],
                        'schemedetail_id' => $schemedetails['id'],
                        'points' => round(($item['grand_total'] / $scheme['point_value']) * $schemedetails['points']),
                        'point_type' => $point_type,
                        'invoice_amount' => $item['grand_total'],
                        'invoice_no' => $item['invoice_no'],
                        'invoice_date' => $item['invoice_date'],
                        'transaction_type' => 'Cr',
                        'sales_id' => $item['id'],
                        'created_at' => getcurentDateTime(),
                    ]);
                }
            });
        });
        if ($transection->isNotEmpty()) {
            Wallet::insert($transection->toArray());
        }
    }
}
if (! function_exists('checkCodeScanScheme')) {
    function checkCodeScanScheme($sales) {}
}
if (! function_exists('salesApproval')) {
    function salesApproval($sales_id)
    {
        // $sales = Sales::where('id',$sales_id)->update(['status_id' => 12]);
        // return Wallet::where('sales_id',$sales_id)->update(['point_type' => 'CP']);
        Wallet::where('sales_id', $sales_id)->update(['point_type' => 'CP']);
        return Sales::where('id', $sales_id)->update(['status_id' => 12]);
    }
}
if (! function_exists('salesReject')) {
    function salesReject($sales_id)
    {
        $sales = Sales::where('id', $sales_id)->update(['status_id' => 14]);
        $wallet = Wallet::where('sales_id', $sales_id)->first();
        WalletDetail::where('wallet_id', $wallet['id'])->delete();
        return $wallet->delete();
    }
}
if (! function_exists('uniqueSalesNo')) {
    function uniqueSalesNo($invoice_no, $seller_id, $fiscalYear)
    {
        return $seller_id . '-' . $invoice_no . '-' . $fiscalYear;
    }
}
if (! function_exists('fiscalYear')) {
    function fiscalYear($invoice_date)
    {
        if (Carbon::parse($invoice_date)->format('m') > 3) {
            $fiscalYear =  Carbon::parse($invoice_date)->format('Y') . "-" . (Carbon::parse($invoice_date)->format('Y') + 1);
        } else {
            $fiscalYear = (Carbon::parse($invoice_date)->format('Y') - 1) . "-" . Carbon::parse($invoice_date)->format('Y');
        }
        return $fiscalYear;
    }
}
if (! function_exists('walletRedemption')) {
    function walletRedemption($data)
    {
        try {
            $redeemed = redeemablebalance($data['customer_id']);
            if ($redeemed['points'] < $data['total_points']) {
                return $response = array('status' => 'error', 'message' => 'insufficient balance', 'redeemable_point' => $redeemed['points']);
            }

            if ($wallet_id = Wallet::insertGetId([
                'active' => 'Y',
                'customer_id' => $data['customer_id'],
                'points' => isset($data['total_points']) ? $data['total_points'] : 0,
                'point_type' => '',
                'transaction_at' => date('Y-m-d H:i:s'),
                'transaction_type' => 'Dr',
                'created_at' => getcurentDateTime(),
            ])) {
                $details = collect([]);

                if (!empty($data['orderdetail'])) {
                    foreach ($data['orderdetail'] as $key => $order) {
                        $details->push([
                            'active' => 'Y',
                            'wallet_id' => $wallet_id,
                            'points' => $order['points'],
                            'product_id' => isset($order['product_id']) ? $order['product_id'] : null,
                            'category_id' => isset($order['category_id']) ? $order['category_id'] : null,
                            'subcategory_id' => isset($order['subcategory_id']) ? $order['subcategory_id'] : null,
                            'quantity' => isset($order['quantity']) ? $order['quantity'] : 0,
                            'created_at' => getcurentDateTime(),
                        ]);
                    }

                    if ($details->isNotEmpty()) {
                        WalletDetail::insert($details->toArray());
                    }
                }
                return $response = array('status' => 'success', 'message' => 'Redeem Successfully', 'wallet_id' => $wallet_id);
            }
            return $response = array('status' => 'error', 'message' => 'insufficient balance');
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
if (! function_exists('redeemablebalance')) {
    function redeemablebalance($customer_id)
    {
        $scheme = SchemeHeader::whereDate('start_date', '>=', date('Y-m-d'))->whereDate('end_date', '<=', date('Y-m-d'))->where('active', '=', 'Y')->select('id', 'points_start_date', 'points_end_date', 'block_points', 'redeem_percents', 'schemes')->first();

        $point = Wallet::where(function ($query) use ($scheme, $customer_id) {
            if (!empty($scheme['points_start_date'])) {
                $query->whereDate('transaction_at', '>=', date('Y-m-d', strtotime($scheme['points_start_date'])));
            }
            if (!empty($scheme['points_end_date'])) {
                $query->whereDate('transaction_at', '<=', date('Y-m-d', strtotime($scheme['points_end_date'])));
            }
            if (!empty($scheme['schemes'])) {
                $query->whereIn('scheme_id', explode(',', $scheme['schemes']));
            }
            $query->where('transaction_type', '=', 'Cr');
            $query->where('point_type', '=', 'CP');
            $query->where('customer_id', '=', $customer_id);
        })->sum('points');
        $debitedpoint = Wallet::where(function ($query) use ($customer_id) {
            if (!empty($scheme['points_start_date'])) {
                $query->whereDate('transaction_at', '>=', date('Y-m-d', strtotime($scheme['points_start_date'])));
            }
            if (!empty($scheme['points_end_date'])) {
                $query->whereDate('transaction_at', '<=', date('Y-m-d', strtotime($scheme['points_end_date'])));
            }
            if (!empty($scheme['schemes'])) {
                $query->whereIn('scheme_id', explode(',', $scheme['schemes']));
            }
            $query->where('transaction_type', '=', 'Dr');
            $query->where('customer_id', '=', $customer_id);
        })->sum('points');
        $point = ($point ==  0) ? $point : ($point - $debitedpoint);
        if (!empty($scheme['block_points'])) {
            $point = ($scheme['redeem_percents'] ==  0) ? $point : ($point - $scheme['block_points']);
        }
        if (!empty($scheme['redeem_percents'])) {
            $point = ($scheme['block_points'] ==  0) ? $point : ($point * $scheme['redeem_percents'] / 100);
        }
        $scheme_id = !empty($scheme['id']) ? $scheme['id'] : null;

        return $response = array('points' => $point, 'scheme_id' => $scheme_id);
    }
}

if (! function_exists('totalDueAmount')) {
    function totalDueAmount($customer_id)
    {
        $totalcredit = Payment::where('customer_id', $customer_id)->sum('amount');
        $totalsales = Sales::where('buyer_id', $customer_id)->sum('grand_total');
        return $totalsales - $totalcredit;
    }
}


function getAllChild($users_id, $all_user)
{

    $children = $all_user->whereIn('reportingid', $users_id)->pluck('id')->toArray();

    return $children;
}

function getCustomerAttachmentByDocumentName($document_name, $customer_id)
{
    return Attachment::where('document_name', $document_name)->where('customer_id', $customer_id)->first();
}

function cretaDate($date)
{

    if (!$date) {
        return null; // Or return today's date: Carbon::now()->format('Y-m-d')
    }

    try {
        return Carbon::parse($date)->format('Y-m-d');
    } catch (\Exception $e) {
        return null; // Handle invalid date formats
    }
}

function cretaDateForFront($date)
{

    if (!$date) {
        return null; // Or return today's date: Carbon::now()->format('Y-m-d')
    }

    try {
        return Carbon::parse($date)->format('d-m-Y');
    } catch (\Exception $e) {
        return null; // Handle invalid date formats
    }
}


function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371)
{
    // convert from degrees to radians
    $latFrom = deg2rad($latitudeFrom);
    $lonFrom = deg2rad($longitudeFrom);
    $latTo = deg2rad($latitudeTo);
    $lonTo = deg2rad($longitudeTo);

    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;

    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
        cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}

function getMonthsBetween($startDate, $endDate)
{
    $months = [];
    $currentDate = $startDate->copy();

    while ($currentDate <= $endDate) {
        $months[] = $currentDate->format('F');
        $currentDate->addMonth();
    }

    return array_unique($months);
}

function generatePassword($length = 10)
{
    $letters = Str::random($length - 3); // Random letters
    $digits = substr(str_shuffle('0123456789'), 0, 3); // Random 3 digits
    $password = str_shuffle($letters . $digits); // Mix them together

    return $password;
}

function getHolidayData($branchIds)
{
    return Holiday::whereIn('branch', $branchIds)->get()->groupBy('branch');
}

// Check if the date is a holiday for a specific branch
function isHoliday($checkDate, $branchId, $holidayData)
{
    if (isset($holidayData[$branchId])) {
        $holidays = explode(',', $holidayData[$branchId]->pluck('holiday_date')->first());
        return in_array($checkDate, $holidays);
    }
    return false;
}

if (!function_exists('getCurrentFinancialYear')) {
    function getCurrentFinancialYear()
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;

        if ($currentMonth >= 4) { // Financial year starts in April
            $startYear = $currentYear;
            $endYear = $currentYear + 1;
        } else {
            $startYear = $currentYear - 1;
            $endYear = $currentYear;
        }

        return "{$startYear}-" . substr($endYear, -2);;
    }
}

function getFinancialYears()
{
    $currentYear = Carbon::now()->year;
    $currentMonth = Carbon::now()->month;

    // Determine the current financial year based on the month
    if ($currentMonth >= 4) {
        // If the month is April (4) or later, the financial year starts in the current year
        $startYear = $currentYear;
    } else {
        // Otherwise, it starts in the previous year
        $startYear = $currentYear - 1;
    }

    // Financial years to return
    return [
        ($startYear - 1) . '-' . $startYear, // Past financial year
        $startYear . '-' . ($startYear + 1), // Current financial year
        ($startYear + 1) . '-' . ($startYear + 2), // Next financial year
    ];
}


function complaintClose($complaint_id)
{
    $complaint = ComplaintTimeline::where(['complaint_id' => $complaint_id, 'status' => '4'])->first();
    if (isset($complaint)) {
        try {
            return $complaint->created_at ? Carbon::parse($complaint->created_at)->format('d-m-Y h:i:s') : '';
        } catch (\Exception $e) {
            return ''; // Return null if parsing fails
        }
    }
    return "Not Closed Yet";
}

function complaintCloseIn($complaint_date, $complaint_id)
{
    $complaint = ComplaintTimeline::where(['complaint_id' => $complaint_id, 'status' => '4'])->first();

    if (isset($complaint)) {
        try {
            $complaintCreatedAt = Carbon::parse($complaint->created_at);
            $complaintDate = Carbon::parse($complaint_date);

            // Calculate the difference in hours
            $hoursDifference = $complaintDate->diff($complaintCreatedAt);
            $hours = str_pad($hoursDifference->h, 2, '0', STR_PAD_LEFT);
            $minutes = str_pad($hoursDifference->i, 2, '0', STR_PAD_LEFT);
            $seconds = str_pad($hoursDifference->s, 2, '0', STR_PAD_LEFT);

            return "{$hours}:{$minutes}:{$seconds}";
        } catch (\Exception $e) {
            return ''; // Return empty if parsing fails
        }
    }

    return "Not Closed Yet";
}

function calculatedTAT($datetocal, $complaint_date)
{
    if (isset($datetocal) && isset($complaint_date)) {
        try {
            $complaintCreatedAt = Carbon::parse($complaint_date);
            $complaintDate = Carbon::parse($datetocal);

            // Calculate the difference in hours
            $hoursDifference = $complaintDate->diff($complaintCreatedAt);
            $hours = str_pad($hoursDifference->h, 2, '0', STR_PAD_LEFT);
            $minutes = str_pad($hoursDifference->i, 2, '0', STR_PAD_LEFT);
            $seconds = str_pad($hoursDifference->s, 2, '0', STR_PAD_LEFT);

            return "{$hours}:{$minutes}:{$seconds}";
        } catch (\Exception $e) {
            return ''; // Return empty if parsing fails
        }
    }

    return "Not Perfomed";
}

function getDateInIndFomate($value)
{
    try {
        return $value ? Carbon::parse($value)->format('d-m-Y') : '';
    } catch (\Exception $e) {
        return ''; // Return null if parsing fails
    }
}

function getPincode($id)
{
    $pincode = Pincode::find($id);
    return $pincode->pincode ?? '';
}

function calcalutedTatByStatus($status, $query, $created_at)
{
    $complaint_status_date = $query->complaint_time_line
        ->where('status', $status)
        ->sortByDesc('id') // Correct ordering method for collections
        ->first();
    if (isset($complaint_status_date->created_at) && isset($query->created_at)) {
        return calculatedTAT($complaint_status_date->created_at, $query->created_at);
    }
    return "Action Not Perfomed";
}

if (!function_exists('getServiceCharge')) {
    function getServiceCharge($data, $serviceType)
    {
        return isset($data['complaints']['service_bill']['service_bill_products'])
            ? $data['complaints']['service_bill']['service_bill_products']
            ->where('service_type', $serviceType)
            ->sum('subtotal') ?? 0.0
            : 0.0;
    }
}

if (!function_exists('sendMessageByInfisms')) {
    function sendMessageByInfisms($mobile_number, $template, $SenderId)
    {
        try {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'http://sms.infisms.co.in/API/SendSMS.aspx?UserID=SILCLN&UserPassword=sil%24clnco&PhoneNumber=' . $mobile_number . '&Text=' . $template . '&SenderId=' . $SenderId . '&AccountType=2&MessageType=0',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING       => '',
                CURLOPT_MAXREDIRS      => 10,
                CURLOPT_TIMEOUT        => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST  => 'GET',
            ));

            $response = curl_exec($curl);

            if ($response === false) {
                throw new Exception('cURL Error: ' . curl_error($curl));
            }

            curl_close($curl);

            // Check response for failure keywords (customize based on API response format)
            if (is_numeric($response)) {
                return [
                    'status'  => 'success',
                    'message' => 'SMS sent successfully',
                    'message_id' => $response
                ];
            } else {
                return [
                    'status'  => 'fail',
                    'message' => 'SMS sending failed',
                    'response' => $response
                ];
            }
        } catch (Exception $e) {
            error_log('SMS Sending Error: ' . $e->getMessage());
            return [
                'status'  => 'fail',
                'message' => $e->getMessage()
            ];
        }
    }
}

if (!function_exists('getCurrentOpeningStk')) {
    function getCurrentOpeningStk($product, $branchId)
    {
        $openingStock = OpeningStock::orWhere(['item_code' => $product->product_code, 'item_code' => $product->sap_code])->where(['item_group' => $product->subcategories->subcategory_name, 'branch_id' => $branchId])->first();
        if (isset($openingStock)) {
            return $openingStock->opening_stocks ?? "0";
        }
        return "0";
    }
}

function generateCertificateNo()
{
    // Build year range (e.g., 2025-26)
    $currentYear = now()->format('Y');
    $nextYear = now()->addYear()->format('y');
    $yearRange = "$currentYear-$nextYear";

    $prefix = "SCEL/$yearRange/";

    // File to store the counter for the current year
    $filePath = "certificate_no_agri_$currentYear.txt";

    // Get current counter or initialize at 0
    $lastNo = Storage::disk('local')->exists($filePath) ? (int) Storage::disk('local')->get($filePath) : 0;

    // Increment and save
    $newNo = $lastNo + 1;
    Storage::disk('local')->put($filePath, $newNo);

    // Return formatted certificate no
    return $prefix . str_pad($newNo, 4, '0', STR_PAD_LEFT);
}

function getMonthQuarterPairs($startDate, $endDate)
{
    $months = [];
    $current = $startDate->copy();

    while ($current <= $endDate) {
        $month = $current->format('Y-m');
        $quarter = 'Q' . ceil($current->month / 3);
        $months[] = [
            'month' => $month,
            'quarter' => $quarter,
            'start' => $current->copy()->startOfMonth()->toDateString(),
            'end' => $current->copy()->endOfMonth()->toDateString()
        ];
        $current->addMonth();
    }

    return $months;
}

if (!function_exists('isCustomerUser')) {
    function isCustomerUser(): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        $customerRoleIds = config('constants.customer_roles');

        return $user->roles->pluck('id')->intersect($customerRoleIds)->isNotEmpty();
    }
}

if (!function_exists('SendPushNotification')) {
    function SendPushNotification(
        $user_id,
        $message,
        $model = 'general',
        $model_id = null,
        $title = 'FieldKonnect',
        $customer_id = null,
        $image = null
    )
    {
        $notification = null;

        try {
            $user = User::find($user_id);

            if (!$user) {
                \Log::warning('Push notification skipped because the user does not exist.', [
                    'user_id' => $user_id,
                    'model' => $model,
                    'model_id' => $model_id,
                ]);
                return false;
            }

            $notification = Notification::create([
                'type' => $title,
                'data' => $message,
                'image' => $image,
                'read' => false,
                'model' => $model ?: 'general',
                'model_id' => $model_id,
                'delivery_status' => 'pending',
                'customer_id' => $customer_id,
                'user_id' => $user->id,
            ]);

            if (empty($user->notification_id)) {
                $notification->update([
                    'delivery_status' => 'failed',
                    'failure_reason' => 'User does not have an FCM token.',
                ]);
                return false;
            }

            $fcmToken = $user->notification_id;
            $deviceType = strtolower(trim((string) $user->device_type));
            $isIosDevice = str_contains($deviceType, 'ios')
                || str_contains($deviceType, 'iphone')
                || str_contains($deviceType, 'ipad')
                || str_contains($deviceType, 'apple');
            $credentialsFile = $isIosDevice
                ? 'elofic-fieldkonnect-firebase-adminsdk-fbsvc-7f8e05239a.json'
                : 'elofic-fieldkonnect-firebase-adminsdk-fbsvc-9eab4a7d6a.json';
            $credentialsPath = storage_path('app/' . $credentialsFile);
            $scopes = ['https://www.googleapis.com/auth/firebase.messaging'];
            $projectId = 'elofic-fieldkonnect';
            $deviceToken = $fcmToken;

            $client = new Client();
            $credentials = new ServiceAccountCredentials($scopes, $credentialsPath);
            $credentials->fetchAuthToken();
            $token = $credentials->getLastReceivedToken()['access_token'];

            $firebaseMessage = [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $message,
                ],
                'data' => [
                    'title' => (string) $title,
                    'body' => (string) $message,
                    'model' => (string) ($model ?: 'general'),
                    'model_id' => $model_id === null ? '' : (string) $model_id,
                ],
            ];

            if (!empty($image)) {
                $image = (string) $image;
                $firebaseMessage['notification']['image'] = $image;
                $firebaseMessage['data']['image'] = $image;
            }

            $androidOptions = [
                'priority' => 'HIGH',
                'notification' => [
                    'sound' => 'default',
                    'notification_priority' => 'PRIORITY_HIGH',
                ],
            ];
            if (!empty($image)) {
                $androidOptions['notification']['image'] = $image;
            }

            $iosOptions = [
                'headers' => [
                    'apns-priority' => '10',
                    'apns-push-type' => 'alert',
                ],
                'payload' => [
                    'aps' => [
                        'sound' => 'default',
                        'mutable-content' => 1,
                    ],
                ],
            ];
            if (!empty($image)) {
                $iosOptions['fcm_options'] = ['image' => $image];
            }

            if (str_contains($deviceType, 'android')) {
                $firebaseMessage['android'] = $androidOptions;
            } elseif ($isIosDevice) {
                $firebaseMessage['apns'] = $iosOptions;
            } else {
                // Keep older users with an empty/unknown device type working.
                $firebaseMessage['android'] = $androidOptions;
                $firebaseMessage['apns'] = $iosOptions;
            }

            $messagePayload = [
                'message' => $firebaseMessage,
            ];

            $response = $client->post("https://fcm.googleapis.com/v1/projects/$projectId/messages:send", [
                'headers' => [
                    'Authorization' => "Bearer $token",
                    'Content-Type'  => 'application/json',
                ],
                'json'    => $messagePayload,
            ]);

            if ($response->getStatusCode() == 200) {
                $notification->update([
                    'delivery_status' => 'sent',
                    'sent_at' => now(),
                    'failure_reason' => null,
                ]);
                \Log::info('Push notification accepted by Firebase.', [
                    'notification_id' => $notification->id,
                    'user_id' => $user_id,
                    'device_type' => $deviceType ?: 'unknown',
                    'credentials_file' => $credentialsFile,
                    'firebase_response' => json_decode((string) $response->getBody(), true),
                ]);
                return true;
            }
        } catch (\Exception $e) {
            if ($notification) {
                $notification->update([
                    'delivery_status' => 'failed',
                    'failure_reason' => Str::limit($e->getMessage(), 2000),
                ]);
            }
            \Log::error("Push notification failed: " . $e->getMessage());
            return false;
        }

        return false;
    }
}


if (!function_exists('StoreLeadNotification')) {
    function StoreLeadNotification($lead_id, $title, $body, $user_id, $model = 'lead')
    {
        LeadNotification::create([
            'model_id' => $lead_id,
            'title' => $title,
            'body' => $body,
            'user_id' => $user_id,
            'model' => $model
        ]);

        // Keep legacy lead_notifications clients working while enriching the
        // canonical notification row created by SendPushNotification.
        Notification::where('user_id', $user_id)
            ->where('data', $body)
            ->where('model', $model)
            ->whereNull('model_id')
            ->latest('id')
            ->limit(1)
            ->update([
                'type' => $title,
                'model_id' => $lead_id,
            ]);

        return true;
    }
}

if (!function_exists('numberToWords')) {
    function numberToWords($number)
    {
        $negative = '';
        if ($number < 0) {
            $negative = 'Minus ';
            $number = abs($number);
        }

        $no = floor($number);
        $point = round($number - $no, 2) * 100;
        $hundred = null;
        $digits_1 = strlen($no);
        $i = 0;
        $str = [];
        $words = [
            0 => '',
            1 => 'One',
            2 => 'Two',
            3 => 'Three',
            4 => 'Four',
            5 => 'Five',
            6 => 'Six',
            7 => 'Seven',
            8 => 'Eight',
            9 => 'Nine',
            10 => 'Ten',
            11 => 'Eleven',
            12 => 'Twelve',
            13 => 'Thirteen',
            14 => 'Fourteen',
            15 => 'Fifteen',
            16 => 'Sixteen',
            17 => 'Seventeen',
            18 => 'Eighteen',
            19 => 'Nineteen',
            20 => 'Twenty',
            30 => 'Thirty',
            40 => 'Forty',
            50 => 'Fifty',
            60 => 'Sixty',
            70 => 'Seventy',
            80 => 'Eighty',
            90 => 'Ninety'
        ];
        $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];

        while ($i < $digits_1) {
            $divider = ($i == 2) ? 10 : 100;
            $number = floor($no % $divider);
            $no = floor($no / $divider);
            $i += ($divider == 10) ? 1 : 2;
            if ($number) {
                $plural = (count($str) && $number > 9) ? '' : null;
                $hundred = (count($str) == 1 && $str[0]) ? ' and ' : null;
                $str[] = ($number < 21) ? $words[$number] . " " . $digits[count($str)] .
                    $plural . " " . $hundred :
                    $words[floor($number / 10) * 10] . " " . $words[$number % 10] . " " .
                    $digits[count($str)] . $plural . " " . $hundred;
            } else $str[] = null;
        }

        $str = array_reverse($str);
        $result = implode('', $str);
        $points = ($point) ? " and " . $words[$point / 10] . " " . $words[$point = $point % 10] . " Paise" : '';

        return $negative . trim($result) . " Rupees" . $points . " Only";
    }
}


function getRoadDistance($lat1,$lng1,$lat2,$lng2)
{
    // $apiKey = "AIzaSyAVSDwHbKULnZa93kYpYINTqX4eaWy9q18";
    $apiKey = "AIzaSyCPVGm19SZOcTwm-9kHGIlYoT_i29iruBI";
    
     

    $url = "https://maps.googleapis.com/maps/api/distancematrix/json?origins=".$lat1.",".$lng1."&destinations=".$lat2.",".$lng2."&key=".$apiKey;

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    curl_close($ch);

    $result = json_decode($response,true);


    if(isset($result['rows'][0]['elements'][0]['distance']['value']))
    {
        $meters = $result['rows'][0]['elements'][0]['distance']['value'];

        $km = $meters / 1000;

        return round($km,2);
    }

    return '';
}

/*
|--------------------------------------------------------------------------
| Login captcha (shown after 3 failed login attempts)
|--------------------------------------------------------------------------
| Self-contained image captcha: GD renders a PNG data URI (SVG fallback when
| GD is unavailable). Only a hash of the code is kept in the session.
*/

if (! function_exists('loginCaptchaCode')) {
    function loginCaptchaCode(int $length = 5): string
    {
        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $code;
    }
}

if (! function_exists('loginCaptchaSvg')) {
    function loginCaptchaSvg(string $code, int $width = 150, int $height = 45): string
    {
        $slot = ($width - 20) / strlen($code);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        $svg .= '<rect width="100%" height="100%" fill="#f8fafc"/>';

        foreach (str_split($code) as $i => $char) {
            $x = round(10 + $i * $slot + $slot / 2 + random_int(-2, 2), 1);
            $y = round($height / 2 + 9 + random_int(-3, 3), 1);
            $svg .= '<text x="' . $x . '" y="' . $y . '" text-anchor="middle" font-family="Verdana, sans-serif" font-size="' . random_int(24, 28) . '" font-weight="700" fill="#1e293b" transform="rotate(' . random_int(-15, 15) . ' ' . $x . ' ' . $y . ')">' . e($char) . '</text>';
        }

        for ($i = 0; $i < 3; $i++) {
            $svg .= '<line x1="' . random_int(0, 20) . '" y1="' . random_int(5, $height - 5) . '" x2="' . random_int($width - 20, $width) . '" y2="' . random_int(5, $height - 5) . '" stroke="#334155" stroke-width="1.6" opacity=".7"/>';
        }

        $svg .= '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}

if (! function_exists('loginCaptchaRender')) {
    function loginCaptchaRender(string $code, int $width = 150, int $height = 45, ?string $ttfFont = null): string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagerotate')) {
            return loginCaptchaSvg($code, $width, $height);
        }

        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 248, 250, 252));

        $palette = [[30, 41, 59], [15, 23, 42], [51, 65, 85]];
        $font = 5;
        $glyphWidth = imagefontwidth($font) + 2;
        $glyphHeight = imagefontheight($font) + 2;
        $slot = ($width - 20) / strlen($code);

        // DejaVu ships with dompdf (a project dependency); fall back to GD's bitmap font without it.
        $ttf = $ttfFont ?? (function_exists('base_path') ? base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf') : null);
        $useTtf = $ttf && is_file($ttf) && function_exists('imagettftext');

        foreach (str_split($code) as $i => $char) {
            if ($useTtf) {
                [$r, $g, $b] = $palette[array_rand($palette)];
                $size = random_int(19, 22);
                $angle = random_int(-18, 18);
                $box = imagettfbbox($size, 0, $ttf, $char);
                $charWidth = abs($box[2] - $box[0]);
                $x = (int) round(10 + $i * $slot + ($slot - $charWidth) / 2) + random_int(-2, 2);
                $y = (int) round($height / 2 + $size / 2) + random_int(-3, 3);
                imagettftext($image, $size, $angle, $x, $y, imagecolorallocate($image, $r, $g, $b), $ttf, $char);
                continue;
            }

            $glyph = imagecreatetruecolor($glyphWidth, $glyphHeight);
            imagealphablending($glyph, false);
            imagesavealpha($glyph, true);
            $transparent = imagecolorallocatealpha($glyph, 248, 250, 252, 127);
            imagefilledrectangle($glyph, 0, 0, $glyphWidth, $glyphHeight, $transparent);

            [$r, $g, $b] = $palette[array_rand($palette)];
            imagestring($glyph, $font, 1, 1, $char, imagecolorallocate($glyph, $r, $g, $b));

            $rotated = imagerotate($glyph, random_int(-15, 15), $transparent);
            imagesavealpha($rotated, true);

            $scale = random_int(215, 240) / 100;
            $dw = (int) round(imagesx($rotated) * $scale);
            $dh = (int) round(imagesy($rotated) * $scale);
            $dx = (int) round(10 + $i * $slot + ($slot - $dw) / 2) + random_int(-2, 2);
            $dy = (int) round(($height - $dh) / 2) + random_int(-3, 3);

            imagecopyresampled($image, $rotated, $dx, $dy, 0, 0, $dw, $dh, imagesx($rotated), imagesy($rotated));

            imagedestroy($glyph);
            imagedestroy($rotated);
        }

        imagesetthickness($image, 2);
        for ($i = 0; $i < 2; $i++) {
            [$r, $g, $b] = $palette[array_rand($palette)];
            imageline($image, random_int(0, 20), random_int(6, $height - 6), random_int($width - 20, $width), random_int(6, $height - 6), imagecolorallocatealpha($image, $r, $g, $b, 50));
        }
        imagesetthickness($image, 1);

        for ($i = 0; $i < 260; $i++) {
            $shade = random_int(90, 200);
            imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), imagecolorallocate($image, $shade, $shade + 10 > 255 ? 255 : $shade + 10, $shade + 30 > 255 ? 255 : $shade + 30));
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,' . base64_encode($png);
    }
}

if (! function_exists('loginCaptchaImage')) {
    function loginCaptchaImage(): Illuminate\Support\HtmlString
    {
        $code = loginCaptchaCode(5);

        session([
            'login_captcha_hash' => Illuminate\Support\Facades\Hash::make($code),
        ]);

        return new Illuminate\Support\HtmlString('<img src="' . e(loginCaptchaRender($code)) . '" alt="captcha" width="150" height="45">');
    }
}

if (! function_exists('loginThrottleKey')) {
    function loginThrottleKey(?string $login = null, ?string $ip = null): string
    {
        $login = $login ?? request()->input('email') ?? request()->input('mobile') ?? '';
        $ip = $ip ?? request()->ip();

        return Str::transliterate(Str::lower($login) . '|' . $ip);
    }
}

if (! function_exists('loginCaptchaRequired')) {
    function loginCaptchaRequired(?string $login = null, ?string $ip = null): bool
    {
        if (! filled($login)) {
            return false;
        }

        $sessionLogin = session('login_captcha_login');
        $sessionAttempts = (int) session('login_failed_attempts', 0);

        if (
            filled($sessionLogin)
            && hash_equals(Str::lower((string) $sessionLogin), Str::lower((string) $login))
            && $sessionAttempts >= 3
        ) {
            return true;
        }

        return Illuminate\Support\Facades\RateLimiter::attempts(loginThrottleKey($login, $ip)) >= 3;
    }
}

if (! function_exists('loginCaptchaCheck')) {
    function loginCaptchaCheck(string $value): bool
    {
        $hash = session('login_captcha_hash');

        // One-time use: a code can never be replayed.
        session()->forget('login_captcha_hash');

        if (! $hash || trim($value) === '') {
            return false;
        }

        return Illuminate\Support\Facades\Hash::check(Str::upper(trim($value)), $hash);
    }
}

/*
|--------------------------------------------------------------------------
| Distributor login scoping
|--------------------------------------------------------------------------
| A "Distributor" user is linked to master_distributors through
| users.customerid. Its distributor_code is the code used in targets and
| SAP sales (bill_to_code / dealer_code).
*/

if (! function_exists('isDistributorUser')) {
    function isDistributorUser(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasRole('Distributor');
    }
}

if (! function_exists('authDistributor')) {
    /** The master distributor of the logged-in Distributor user, or null. */
    function authDistributor(): ?App\Models\MasterDistributor
    {
        if (! isDistributorUser()) {
            return null;
        }

        static $cache = [];
        $id = (int) Auth::user()->customerid;

        if (! array_key_exists($id, $cache)) {
            $cache[$id] = $id ? App\Models\MasterDistributor::find($id) : null;
        }

        return $cache[$id];
    }
}

if (! function_exists('authDistributorCode')) {
    /**
     * Distributor code of the logged-in Distributor user. When it is unknown a
     * value that matches nothing is returned, so a filter never falls open.
     */
    function authDistributorCode(): string
    {
        $code = trim((string) optional(authDistributor())->distributor_code);

        return $code !== '' ? $code : '__no_distributor_code__';
    }
}

if (! function_exists('authDistributorCodes')) {
    /**
     * Every spelling of the logged-in distributor's code found in SAP sales (bill_to_code) and
     * dealer targets (customer_code): codes are matched like TargetAchievementService::normCode
     * (case and leading zeros ignored). Use with whereIn; never empty, so a filter cannot fall open.
     */
    function authDistributorCodes(): array
    {
        $code = authDistributorCode();
        if ($code === '__no_distributor_code__') {
            return [$code];
        }

        static $cache = [];
        if (isset($cache[$code])) {
            return $cache[$code];
        }

        $norm = ltrim(mb_strtolower(trim($code)), '0');
        $sql = \App\Services\TargetAchievementService::normCodeSql('%s') . ' = ?';

        $codes = Illuminate\Support\Facades\Cache::remember('distributor_codes:' . md5($code), 3600, function () use ($code, $norm, $sql) {
            $found = [$code];
            foreach (['sap_primary_sales' => 'bill_to_code', 'salestargetcustomers' => 'customer_code'] as $table => $column) {
                if (Illuminate\Support\Facades\Schema::hasTable($table)) {
                    $found = array_merge($found, DB::table($table)
                        ->whereRaw(sprintf($sql, $column), [$norm])
                        ->distinct()->pluck($column)->all());
                }
            }

            return array_values(array_unique(array_map('strval', $found)));
        });

        return $cache[$code] = $codes;
    }
}

if (!function_exists('nameChips')) {
    /**
     * Render a list of people as chips for listing tables (styled by
     * public/assets/css/listing-premium.css). Shows the first $max names,
     * then a "+N" chip whose tooltip lists the rest.
     *
     * @param  iterable|string|null  $names  names, or a ", " separated string
     */
    function nameChips($names, int $max = 3): string
    {
        if (is_string($names)) {
            $names = explode(',', $names);
        }

        $names = collect($names ?? [])
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        if ($names->isEmpty()) {
            return '<span class="text-muted">-</span>';
        }

        $chip = function (string $name): string {
            // first + last word: "Rashmi Ranjan Behera" -> "RB"
            $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
            $initials = mb_strtoupper(mb_substr($parts[0], 0, 1)
                . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));

            return '<span class="lp-chip" title="' . e($name) . '">'
                . '<span class="lp-chip-av">' . e($initials) . '</span>'
                . '<span class="lp-chip-tx">' . e($name) . '</span>'
                . '</span>';
        };

        $html = $names->take($max)->map($chip)->implode('');

        $rest = $names->slice($max);
        if ($rest->isNotEmpty()) {
            $html .= '<span class="lp-chip lp-chip-more" title="' . e($rest->implode(', ')) . '">+'
                . $rest->count() . '</span>';
        }

        return '<div class="lp-chips">' . $html . '</div>';
    }
}
