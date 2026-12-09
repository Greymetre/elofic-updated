<?php

namespace App\Http\Controllers;

use App\DataTables\VisitorDataTable;
use App\Exports\PrimarySalesExport;
use App\Models\SapPrimarySale;
use Illuminate\Http\Request;
use App\Models\{User, Customers, Order, Branch, Division, CheckIn, BeatSchedule, Sales, SalesTarget, OrderDetails, TourProgramme, Wallet, Product, UserActivity, UserCityAssign, Address, TourDetail, TransactionHistory, EmployeeDetail, SalesTargetUsers, Attendance, DealerPortalSettings, ParentDetail, VisitReport, PrimarySales, Redemption};
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Imports\PrimarySalesImport;
use DataTables;
use Validator;
use Gate;
use Carbon\Carbon;
use App\Exports\PrimarySalesTemplate;
use Excel;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->DAILY_VISIT_TARGET = 15;
    }
    public function index(Request $request)
    {
        abort_if(Gate::denies('dashboard_access'), Response::HTTP_FORBIDDEN, 'Forbidden,' . PHP_EOL . 'You don\'t have the right permissions. Please contact to the admin.');
        $dashboardZones = Branch::where('active', 'Y')
            ->when($this->eloficScopeBranchIds() !== null, fn ($query) => $query->whereIn('id', $this->eloficScopeBranchIds()))
            ->orderBy('branch_name')
            ->get(['id', 'branch_name']);

        return view('dashboard.index', compact('dashboardZones'));
        $users_ids = getUsersReportingToAuth();
        // $users= User::where('active','=','Y')->whereIn('reportingid', $users_ids)->select('id','name')->get();
        $branches = Branch::latest()->get();
        $divisions = Division::latest()->get();
        $currentYear = Carbon::now()->year;
        $years = range($currentYear - 2, $currentYear + 2);
        $retailers = Customers::where('customertype', '2')->get();
        $sales_persons = User::latest()->get();
        $uniqueProductsNewGroup = Product::latest()->get()->unique('new_group');
        $dealers_and_distibutors = Customers::where('customertype', [3, 4])->get();
        $users = User::latest()->get();
        $products = Product::latest()->get()->unique('model_no');

        $ps_branches = PrimarySales::select('final_branch')->distinct()->get();
        $ps_divisions = PrimarySales::select('division')->distinct()->get();
        $ps_months = PrimarySales::select('month')->distinct()->get();
        $ps_dealers = PrimarySales::select('dealer')->distinct()->get();
        $ps_new_group_names = PrimarySales::select('new_group')->distinct()->get();
        $ps_product_models = PrimarySales::select('product_name')->distinct()->get();
        $ps_sales_persons = PrimarySales::select('sales_person')->distinct()->get();
        // dd('sssssssssssss');

        $userData = TransactionHistory::select(
            DB::raw('YEAR(max_date) as year'),
            DB::raw('MONTH(max_date) as month'),
            DB::raw('COUNT(*) as count')
        )
            ->from(DB::raw("(SELECT MAX(created_at) as max_date, YEAR(created_at) as year, MONTH(created_at) as month, customer_id 
                        FROM transaction_histories 
                        GROUP BY year, month, customer_id) as temp_table"))
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();
        // dd($userData)    ;


        $labels = [];
        $data = [];

        foreach ($userData as $user) {
            $month = date('F', mktime(0, 0, 0, $user->month, 1)); // Convert month number to month name
            $labels[] = "$month $user->year";
            $data[] = $user->count;
        }

        $userData2 = TransactionHistory::select(DB::raw('YEAR(created_at) as year, MONTH(created_at) as month, SUM(point) as count'))
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        $labels2 = [];
        $data2 = [];

        foreach ($userData2 as $user) {
            $month = date('F', mktime(0, 0, 0, $user->month, 1)); // Convert month number to month name
            $labels2[] = "$month $user->year";
            $data2[] = $user->count;
        }

        $userData3 = Redemption::select(DB::raw('YEAR(created_at) as year, MONTH(created_at) as month, SUM(redeem_amount) as count'))
            ->where('status', '!=', '2')
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        $labels3 = [];
        $data3 = [];

        foreach ($userData3 as $user) {
            $month = date('F', mktime(0, 0, 0, $user->month, 1)); // Convert month number to month name
            $labels3[] = "$month $user->year";
            $data3[] = $user->count;
        }

        $total_qty = PrimarySales::sum('quantity');
        $total_sale = PrimarySales::sum('net_amount');

        $dealer_poster_setting = DealerPortalSettings::first();

        return view('dashboard.index', compact('users', 'branches', 'divisions', 'years', 'sales_persons', 'retailers', 'dealers_and_distibutors', 'products', 'uniqueProductsNewGroup', 'ps_branches', 'ps_divisions', 'ps_months', 'ps_dealers', 'ps_product_models', 'ps_new_group_names', 'ps_sales_persons', 'labels', 'data', 'labels2', 'data2', 'labels3', 'data3', 'total_qty', 'total_sale', 'dealer_poster_setting'));
    }

    public function dashboardData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);

        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }
        /*============= Query Customers ====================*/
        $totalcustomers = Customers::where(function ($query) use ($users) {
            $query->whereIn('created_by', $users);
        })
            ->select('customertype')->get();
        /*============ Query CheckIn ===============*/
        $datacheckin = CheckIn::with('customers')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('checkin_date', '>=', $query_start_date);
            $query->where('checkin_date', '<=', $query_end_date);
            $query->whereIn('user_id', $users);
        })
            ->select('customer_id', 'checkin_date', 'user_id')->get();
        /*============= Query Orders ====================*/
        $dataorders = Order::with('buyers', 'orderdetails')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('order_date', '>=', $query_start_date);
            $query->where('order_date', '<=', $query_end_date);
            $query->whereIn('created_by', $users);
        })
            ->select('id', 'grand_total', 'order_date', 'buyer_id', 'seller_id', 'created_by')
            ->get();
        $datatours = TourProgramme::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('date', '>=', $query_start_date);
            $query->where('date', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->whereIn('type', ['Tour', 'Central Market', 'Suburban'])
            ->select('userid', 'date')->get();
        /*========= KPIs Counts ==============*/
        $tours = $datatours->where('date', '>=', $fromdate)->where('date', '<=', $todate);
        $uniquetours = $tours->unique('date')->all();
        $customercount = 0;
        foreach ($uniquetours as $key => $tourdate) {
            $tourcount = $tours->where('date', '=', $tourdate['date'])->count();
            if ($tourcount >= 1) {
                $customercount = $customercount + ($tourcount * $this->DAILY_VISIT_TARGET);
            }
        }
        $data['visittarget'] = $customercount;
        // Visited Counts
        $uniquecheckin = $datacheckin->where('checkin_date', '>=', $fromdate)->where('checkin_date', '<=', $todate);
        $getuniquecheckin = $uniquecheckin->unique('customer_id', 'checkin_date')->values()->all();
        $data['visitedcounter'] = count($getuniquecheckin);
        // Beat Adherance Percentage
        $data['beatadherance'] = ($data['visittarget'] >= 1) ? number_format((float)(($data['visitedcounter'] * 100) / $data['visittarget']), 2, '.', '') : 0;
        // Active Buyer Count
        $data['activebuyercount'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->unique('buyer_id')
            ->count();
        // Beat Productivity 
        $data['beatproductivity'] = ($data['activebuyercount'] >= 1) ? number_format((float)($data['activebuyercount'] / $data['visitedcounter']), 2, '.', '') : 0;
        //Active Dealers Count 
        $data['activedealerscount'] = $dataorders->where('order_date', '>=', $activeStartDate)
            ->where('buyers.customertype', '=', 2)
            ->unique('buyer_id')
            ->count();
        // Active Stockist Count
        $data['activeStockistcount'] = $dataorders->where('order_date', '>=', $activeStartDate)
            ->where('buyers.customertype', '=', 3)
            ->unique('buyer_id')
            ->count();
        //Active Fleet Owner Count
        $data['activeFleetOwnercount'] = $dataorders->where('order_date', '>=', $activeStartDate)
            ->where('buyers.customertype', '=', 6)
            ->unique('buyer_id')
            ->count();
        //Active Mechanics Count
        $data['activeMechanicscount'] = Wallet::whereDate('transaction_at', '>=', $activeStartDate)
            ->whereHas('customers', function ($query) {
                $query->where('customertype', '=', 6);
            })
            ->groupBy('customer_id')
            ->count();

        $data['totaldealerscount'] = $totalcustomers->where('customertype', '=', 2)->count();
        // Active Stockist Count
        $data['totalStockistcount'] = $totalcustomers->where('customertype', '=', 3)->count();
        //Active Fleet Owner Count
        $data['totalFleetOwnercount'] = $totalcustomers->where('customertype', '=', 6)->count();
        //Total Mechanics
        $data['totalMechanicscount'] = $totalcustomers->where('customertype', '=', 4)->count();
        /*============== Monthly Beat Adherence Data ==============*/
        $data['monthbeatAdherence'] = $month_calendar->map(function ($item, $key) use ($datacheckin, $dataorders, $datatours) {
            $tourcount = $datatours->where('date', '=', $item['date'])->count();
            $item['visit_target'] = $tourcount * $this->DAILY_VISIT_TARGET;
            $item['counter_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->unique('customer_id', 'checkin_date')
                ->count();
            $item['productive_counter'] = $dataorders->where('order_date', '=', $item['date'])->unique('buyer_id')->count();
            $item['date'] = date('d', strtotime($item['date']));
            unset($item['beatcustomers']);
            return $item;
        });
        /*============== Yearly Beat Adherence Data ==============*/
        $data['yearbeatAdherence'] = $year_calendar->map(function ($item, $key) use ($datacheckin, $dataorders, $datatours) {
            $month_start_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '01'));
            $month_end_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '31'));
            $tourcount = $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->count();
            $item['visit_target'] = $tourcount * $this->DAILY_VISIT_TARGET;
            $monthscheckins = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date);

            $getuniquecheckin = $monthscheckins->unique('customer_id', 'checkin_date')->values()->all();
            $item['counter_visited'] = count($getuniquecheckin);
            $item['productive_counter'] = $dataorders->where('order_date', '>=', $month_start_date)
                ->where('order_date', '<=', $month_end_date)
                ->unique('buyer_id', 'order_date')
                ->count();
            return $item;
        });

        return response()->json($data);
    }

    public function travelSummaryData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-01")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $year_calendar = collect([]);
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }

        /*========== Query Tour =======================*/
        $datatours =  TourProgramme::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('date', '>=', $query_start_date);
            $query->where('date', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->select('id', 'userid', 'date', 'type')
            ->orderBy('date', 'asc')->get();

        $datatourdetails = TourDetail::with('tourinfo')->whereHas('tourinfo', function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('date', '>=', $query_start_date);
            $query->where('date', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->select('tourid', 'visited_cityid')->get();
        // Days Toured Count
        $data['daystouredcount'] = $datatours->where('date', '>=', $fromdate)->where('date', '<=', $todate)->where('type', '=', 'Tour')->count();
        // Days Office Work Count 
        $data['daysOfficeWorkCount'] = $datatours->where('date', '>=', $fromdate)->where('date', '<=', $todate)->where('type', '=', 'Office Work')->count();
        // Days Central Market Count 
        $data['daysCentralMarketcount'] =  $datatours->where('date', '>=', $fromdate)->where('date', '<=', $todate)->where('type', '=', 'Central Market')->count();
        // Days Suburban Count
        $data['daysSuburbancount'] =  $datatours->where('date', '>=', $fromdate)->where('date', '<=', $todate)->where('type', '=', 'Suburban')->count();
        // Cities Covered Count
        $data['citiescoveredcount'] =  $datatourdetails->unique('visited_cityid')->count();
        /*========= Tour Plan ================*/

        $data['yeartours'] = $year_calendar->map(function ($item, $key) use ($datatours) {
            $month_start_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '01'));
            $month_end_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '31'));
            // Days Toured Count
            $item['daystouredcount'] = $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->where('type', '=', 'Tour')->count();
            // Days Office Work Count 
            $item['daysOfficeWorkCount'] = $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->where('type', '=', 'Office Work')->count();
            // Days Central Market Count 
            $item['daysCentralMarketcount'] =  $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->where('type', '=', 'Central Market')->count();
            // Days Suburban Count
            $item['daysSuburbancount'] =  $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->where('type', '=', 'Suburban')->count();
            return $item;
        });
        return response()->json($data);
    }
    public function visitSummaryData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $monthStartDate = date('Y-m-d', strtotime(date("Y-m-01")));
        $monthEndDate = date('Y-m-d', strtotime(date("Y-m-d")));
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);
        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }
        /*============ Query BeatShedule ===============*/
        $databeatschedule = BeatSchedule::with('beatcustomers', 'beatcustomers.customers')
            ->where(function ($query) use ($query_start_date, $query_end_date, $users) {
                $query->where('beat_date', '>=', $query_start_date);
                $query->where('beat_date', '<=', $query_end_date);
                $query->whereIn('user_id', $users);
            })
            ->select('id', 'beat_id', 'beat_date')->get();
        /*============= Query Customers ====================*/
        $datacustomers = Customers::with('beatdetails')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('created_at', '>=', $query_start_date);
            $query->where('created_at', '<=', $query_end_date);
            $query->whereIn('created_by', $users);
        })
            ->select('id', 'customertype', 'created_at')->get();
        /*============ Query CheckIn ===============*/
        $datacheckin = CheckIn::with('customers')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('checkin_date', '>=', $query_start_date);
            $query->where('checkin_date', '<=', $query_end_date);
            $query->whereIn('user_id', $users);
        })
            ->select('customer_id', 'checkin_date', 'user_id')->get();
        /*============= Query Orders ====================*/
        $dataorders = Order::with('buyers', 'orderdetails')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('order_date', '>=', $query_start_date);
            $query->where('order_date', '<=', $query_end_date);
            $query->whereIn('created_by', $users);
        })
            ->select('id', 'grand_total', 'order_date', 'buyer_id', 'seller_id', 'created_by')
            ->get();
        $datatours = TourProgramme::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('date', '>=', $query_start_date);
            $query->where('date', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->where('type', '=', 'Tour')
            ->select('userid', 'date')->get();
        // Customer Registerd Count                 
        $data['newSTUsregisteredcount'] =  Customers::whereDate('created_at', '>=', $fromdate)
            ->whereDate('created_at', '<=', $todate)
            ->whereIn('created_by', $users)
            ->where('customertype', '=', '5')
            ->count();
        $data['newFleetOwnercount'] =  Customers::whereDate('created_at', '>=', $fromdate)
            ->whereDate('created_at', '<=', $todate)
            ->whereIn('created_by', $users)
            ->where('customertype', '=', '6')
            ->count();
        $data['newMechanicregisteredcount'] =  Customers::whereDate('created_at', '>=', $fromdate)
            ->whereDate('created_at', '<=', $todate)
            ->whereIn('created_by', $users)
            ->where('customertype', '=', 4)
            ->count();
        $data['newDealerRegisteredcount'] =  Customers::whereDate('created_at', '>=', $fromdate)
            ->whereDate('created_at', '<=', $todate)
            ->whereIn('created_by', $users)
            ->where('customertype', '=', '2')
            ->count();
        // Customer Visited Count  
        $data['visitedstuscount'] = $datacheckin->where('checkin_date', '>=', $fromdate)
            ->where('checkin_date', '<=', $todate)
            ->where('customers.customertype', '=', 5)
            ->unique('customer_id', 'checkin_date')
            ->count();
        $data['visitedFleetOwnercount'] = $datacheckin->where('checkin_date', '>=', $fromdate)
            ->where('checkin_date', '<=', $todate)
            ->where('customers.customertype', '=', 6)
            ->unique('customer_id', 'checkin_date')
            ->count();
        $data['visitedMechanicCount'] = $datacheckin->where('checkin_date', '>=', $fromdate)
            ->where('checkin_date', '<=', $todate)
            ->where('customers.customertype', '=', 4)
            ->unique('customer_id', 'checkin_date')
            ->count();
        $data['visitedDealerCount'] = $datacheckin->where('checkin_date', '>=', $fromdate)
            ->where('checkin_date', '<=', $todate)
            ->where('customers.customertype', '=', 2)
            ->unique('customer_id', 'checkin_date')
            ->count();

        /*========= Counter Data ================*/
        $data['month_created_data'] = $month_calendar->map(function ($item, $key) use ($datacustomers, $users) {
            $item['dealer_registered'] = Customers::whereDate('created_at', '=', $item['date'])
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '2')
                ->count();
            $item['stus_registered'] = Customers::whereDate('created_at', '=', $item['date'])
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '5')
                ->count();
            $item['mechanic_registered'] = Customers::whereDate('created_at', '=', $item['date'])
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '4')
                ->count();
            $item['fleet_owner_registered'] = Customers::whereDate('created_at', '=', $item['date'])
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '6')
                ->count();
            $item['label'] = date('d', strtotime($item['date']));
            return $item;
        });
        $data['year_created_data'] = $year_calendar->map(function ($item, $key) use ($datacustomers, $users) {
            $month_start_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '01'));
            $month_end_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '31'));

            $item['dealer_registered'] = Customers::whereDate('created_at', '>=', $month_start_date)
                ->whereDate('created_at', '<=', $month_end_date)
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '2')
                ->count();
            $item['stus_registered'] = Customers::whereDate('created_at', '>=', $month_start_date)
                ->whereDate('created_at', '<=', $month_end_date)
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '5')
                ->count();
            $item['mechanic_registered'] = Customers::whereDate('created_at', '>=', $month_start_date)
                ->whereDate('created_at', '<=', $month_end_date)
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '4')
                ->count();
            $item['fleet_owner_registered'] = Customers::whereDate('created_at', '>=', $month_start_date)
                ->whereDate('created_at', '<=', $month_end_date)
                ->whereIn('created_by', $users)
                ->where('customertype', '=', '6')
                ->count();
            return $item;
        });
        /*============== Beat Adherence Data ==============*/
        $data['monthbeatAdherence'] = $month_calendar->map(function ($item, $key) use ($databeatschedule, $datacheckin, $dataorders, $datacustomers, $datatours) {
            $tourcount = $datatours->where('date', '=', $item['date'])->count();
            $item['visit_target'] = $tourcount * $this->DAILY_VISIT_TARGET;
            $item['counter_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->unique('customer_id', 'checkin_date')->count();
            $item['dealer_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->where('customers.customertype', '=', 2)
                ->unique('customer_id', 'checkin_date')
                ->count();
            $item['stus_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->where('customers.customertype', '=', 5)
                ->unique('customer_id', 'checkin_date')
                ->count();
            $item['mechanic_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->where('customers.customertype', '=', 4)
                ->unique('customer_id', 'checkin_date')
                ->count();
            $item['fleet_owner_visited'] = $datacheckin->where('checkin_date', '=', $item['date'])
                ->where('customers.customertype', '=', 6)
                ->unique('customer_id', 'checkin_date')
                ->count();
            $item['productive_counter'] = $dataorders->where('order_date', '=', $item['date'])
                ->unique('buyer_id', 'order_date')->count();
            $item['date'] = date('d', strtotime($item['date']));
            unset($item['beatcustomers']);
            return $item;
        });

        $data['yearbeatAdherence'] = $year_calendar->map(function ($item, $key) use ($databeatschedule, $datacheckin, $dataorders, $datacustomers, $datatours) {
            $month_start_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '01'));
            $month_end_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '31'));
            $tourcount = $datatours->where('date', '>=', $month_start_date)->where('date', '<=', $month_end_date)->count();
            $item['visit_target'] = $tourcount * $this->DAILY_VISIT_TARGET;

            $item['counter_visited'] = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date)
                ->unique('checkin_date', 'customer_id')
                ->count();
            $item['productive_counter'] = $dataorders->where('order_date', '>=', $month_start_date)
                ->where('order_date', '<=', $month_end_date)
                ->unique('order_date', 'buyer_id')
                ->count();
            $item['dealer_visited'] = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date)
                ->where('customers.customertype', '=', 2)
                ->unique('checkin_date', 'customer_id')
                ->count();
            $item['stus_visited'] = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date)
                ->where('customers.customertype', '=', 5)
                ->unique('checkin_date', 'customer_id')
                ->count();
            $item['mechanic_visited'] = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date)
                ->where('customers.customertype', '=', 4)
                ->unique('checkin_date', 'customer_id')
                ->count();
            $item['fleet_owner_visited'] = $datacheckin->where('checkin_date', '>=', $month_start_date)
                ->where('checkin_date', '<=', $month_end_date)
                ->where('customers.customertype', '=', 6)
                ->unique('checkin_date', 'customer_id')
                ->count();
            return $item;
        });
        return response()->json($data);
    }
    public function couponSummaryData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $monthStartDate = date('Y-m-d', strtotime(date("Y-m-01")));
        $monthEndDate = date('Y-m-d', strtotime(date("Y-m-d")));
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        /*=========== Query Wallet ======================*/
        $datawallets = Wallet::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('transaction_at', '>=', $query_start_date);
            $query->where('transaction_at', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->select('point_type', 'points', 'quantity', 'transaction_at', 'transaction_type')->get();
        /*=========== Points Counts ======================*/
        $data['couponsCollectedValue'] =  $datawallets->where('point_type', '=', 'coupon')
            ->where('transaction_at', '>=', $fromdate)
            ->where('transaction_at', '<=', $todate)
            ->sum('quantity');
        $data['couponsCollectedPoints'] =  $datawallets->where('point_type', '=', 'coupon')
            ->where('transaction_at', '>=', $fromdate)
            ->where('transaction_at', '<=', $todate)
            ->sum('points');
        $data['mrpCollectedValue'] =  $datawallets->where('point_type', '=', 'mrp')
            ->where('transaction_at', '>=', $fromdate)
            ->where('transaction_at', '<=', $todate)
            ->sum('quantity');
        $data['mrpCollectedPoints'] =  $datawallets->where('point_type', '=', 'mrp')
            ->where('transaction_at', '>=', $fromdate)
            ->where('transaction_at', '<=', $todate)
            ->sum('points');
        /*========= Coupons Summary ==========*/
        $monthsumpoints = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->sum('points');
        $monthsumquantity = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->sum('quantity');
        $yearsumpoints = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->sum('points');
        $yearsumquantity = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->sum('quantity');
        $month_coupon_point = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'coupon')
            ->sum('points');
        $month_mrp_point = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'mrp')
            ->sum('points');
        $month_coupon_quantity = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'coupon')
            ->sum('quantity');
        $month_mrp_quantity = $datawallets->where('transaction_at', '>=', $monthStartDate)
            ->where('transaction_at', '<=', $monthEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'mrp')
            ->sum('points');
        $year_coupon_point = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'coupon')
            ->sum('points');
        $year_mrp_point = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'mrp')
            ->sum('points');
        $year_coupon_quantity = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'coupon')
            ->sum('quantity');
        $year_mrp_quantity = $datawallets->where('transaction_at', '>=', $yearStartDate)
            ->where('transaction_at', '<=', $yearEndDate)
            ->where('transaction_type', '=', 'Cr')
            ->where('point_type', '=', 'mrp')
            ->sum('quantity');
        $data['coupon_summary_chart'] = collect([
            'month_coupon_point' => ($monthsumpoints >= 1 && $month_coupon_point >= 1) ? round(($month_coupon_point * 100) / $monthsumpoints) : 0,
            'month_mrp_point' => ($monthsumpoints >= 1 && $month_mrp_point >= 1) ? round(($month_mrp_point * 100) / $monthsumpoints) : 0,
            'month_coupon_quantity' => ($monthsumquantity >= 1 && $month_coupon_quantity >= 1) ? round(($month_coupon_quantity * 100) / $monthsumquantity) : 0,
            'month_mrp_quantity' => ($monthsumquantity >= 1 && $month_mrp_quantity >= 1) ? round(($month_mrp_quantity * 100) / $monthsumquantity) : 0,
            'year_coupon_point' => ($yearsumpoints >= 1 && $year_coupon_point >= 1) ? round(($year_coupon_point * 100) / $yearsumpoints) : 0,
            'year_mrp_point' => ($yearsumpoints >= 1 && $year_mrp_point >= 1) ? round(($year_mrp_point * 100) / $yearsumpoints) : 0,
            'year_coupon_quantity' => ($yearsumquantity >= 1 && $year_coupon_quantity >= 1) ? round(($year_coupon_quantity * 100) / $yearsumquantity) : 0,
            'year_mrp_quantity' => ($yearsumquantity >= 1 && $year_mrp_quantity >= 1) ? round(($year_mrp_quantity * 100) / $yearsumquantity) : 0,
        ]);
        return response()->json($data);
    }
    public function orderSummaryData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $monthStartDate = date('Y-m-d', strtotime(date("Y-m-01")));
        $monthEndDate = date('Y-m-d', strtotime(date("Y-m-d")));
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);
        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }
        /*============= Query Orders ====================*/
        $dataorders = Order::with('buyers', 'orderdetails')->where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('order_date', '>=', $query_start_date);
            $query->where('order_date', '<=', $query_end_date);
            $query->whereIn('created_by', $users);
        })
            ->select('id', 'grand_total', 'order_date', 'buyer_id', 'seller_id', 'created_by')->get();
        $datatargets = SalesTarget::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('startdate', '>=', $query_start_date);
            $query->where('enddate', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->select('startdate', 'enddate', 'amount')->get();
        /*============= Query Sales ====================*/
        $datasales = Sales::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('invoice_date', '>=', $query_start_date);
            $query->where('invoice_date', '<=', $query_end_date);
            $query->whereIn('created_by', $users);
        })
            ->select('id', 'grand_total', 'invoice_date', 'buyer_id', 'seller_id', 'created_by')->get();
        /*============= Orders Count ====================*/
        $data['orderCollectedCount'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->count();
        $data['orderCollectedSum'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->sum('grand_total');
        $ggplids = Product::where('category_id', '=', '1')->pluck('id')->toArray();
        $gpdids = Product::where('category_id', '=', '2')->pluck('id')->toArray();
        $gdplids = Product::where('category_id', '=', '3')->pluck('id')->toArray();
        $data['GGPLorderCollectedCount'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $ggplids)
            ->count();
        $data['GGPLorderCollectedSum'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $ggplids)
            ->sum('grand_total');
        $data['GPDorderCollectedCount'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $gpdids)
            ->count();
        $data['GPDorderCollectedSum'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $gpdids)
            ->sum('grand_total');
        $data['GDGLorderCollectedCount'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $gdplids)
            ->count();
        $data['GDGLorderCollectedSum'] = $dataorders->where('order_date', '>=', $fromdate)
            ->where('order_date', '<=', $todate)
            ->whereIn('orderdetails.product_id', $gdplids)
            ->sum('grand_total');
        /*========= Order Summary =============*/
        $data['top_products'] = OrderDetails::with('products')
            ->whereHas('orders', function ($query) {
                $query->whereYear('order_date', '=', date('Y'));
            })
            ->select(['product_id', DB::raw("SUM(price) as total_price"), DB::raw("SUM(quantity) as total_quantity")])
            ->groupBy('product_id')
            ->orderBy('total_price')
            ->limit(10)
            ->get();
        $data['yeartargetachievement'] = $year_calendar->map(function ($item, $key) use ($dataorders, $datasales, $datatargets) {
            $month_start_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '01'));
            $month_end_date = date('Y-m-d', strtotime($item['year'] . '-' . $item['month'] . '-' . '31'));
            $item['achievement'] = $dataorders->where('order_date', '>=', $month_start_date)
                ->where('order_date', '<=', $month_end_date)
                ->sum('grand_total');
            $item['salesachievement'] = $datasales->where('invoice_date', '>=', $month_start_date)
                ->where('invoice_date', '<=', $month_end_date)
                ->sum('grand_total');
            $item['target'] = $datatargets->where('startdate', '>=', $month_start_date)
                ->where('startdate', '<=', $month_end_date)
                ->where('enddate', '>=', $month_start_date)
                ->where('enddate', '<=', $month_end_date)
                ->sum('amount');
            return $item;
        });
        $data['top_representatives'] = Order::with('createdbyname')
            ->whereYear('order_date', '=', date('Y'))
            ->select(['created_by', DB::raw("SUM(grand_total) as total_amount"), DB::raw("SUM(total_qty) as total_quantity")])
            ->groupBy('created_by')
            ->orderBy('total_amount')
            ->limit(10)
            ->get();
        $userscities = UserCityAssign::with('userinfo')->select('userid')->groupBy('userid')->get();
        $data['orders_by_zone'] = $userscities->map(function ($item, $key) {
            $item['zone_name'] =  $item['userinfo']['location'];
            $citiesids = UserCityAssign::where('userid', '=', $item['userid'])->pluck('city_id')->toArray();

            $item['order_amount'] = Order::whereHas('customeraddress', function ($query) use ($citiesids) {
                $query->whereYear('order_date', '=', date('Y'));
                $query->whereIn('city_id', $citiesids);
            })->sum('grand_total');
            $item['sales_amount'] = Sales::whereHas('customeraddress', function ($query) use ($citiesids) {
                $query->whereYear('invoice_date', '=', date('Y'));
                $query->whereIn('city_id', $citiesids);
            })->sum('grand_total');
            return $item;
        });
        $statesname = Address::with('statename')->whereNotNull('customer_id')->whereNotNull('state_id')->select('state_id')->groupBy('state_id')->get();
        $data['orders_by_state'] = $statesname->map(function ($item, $key) {
            $item['state_name'] =  $item['statename']['state_name'];
            $item['order_amount'] = Order::whereHas('customeraddress', function ($query) use ($item) {
                $query->whereYear('order_date', '=', date('Y'));
                $query->where('state_id', $item['state_id']);
            })->sum('grand_total');
            $item['sales_amount'] = Sales::whereHas('customeraddress', function ($query) use ($item) {
                $query->whereYear('invoice_date', '=', date('Y'));
                $query->where('state_id', $item['state_id']);
            })->sum('grand_total');
            unset($item['statename']);
            return $item;
        });
        return response()->json($data);
    }
    public function salesSummaryData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $monthStartDate = date('Y-m-d', strtotime(date("Y-m-01")));
        $monthEndDate = date('Y-m-d', strtotime(date("Y-m-d")));
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);
        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }
        /*=========== Query SalesTarget ======================*/
        $datatargets = SalesTarget::where(function ($query) use ($query_start_date, $query_end_date, $users) {
            $query->where('startdate', '>=', $query_start_date);
            $query->where('enddate', '<=', $query_end_date);
            $query->whereIn('userid', $users);
        })
            ->select('startdate', 'enddate', 'amount');
        $data['top_sales_representatives'] = Sales::with('createdbyname')
            ->whereYear('invoice_date', '=', date('Y'))
            ->select(['created_by', DB::raw("SUM(grand_total) as total_amount"), DB::raw("SUM(total_qty) as total_quantity")])
            ->groupBy('created_by')
            ->orderBy('total_amount')
            ->limit(10)
            ->get();
        return response()->json($data);
    }
    public function activityDashboardCount(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $users = getUsersReportingToAuth($userid);
        /*========= User Activities ==============*/
        $data['activities'] = UserActivity::with('customers', 'users')
            ->where(function ($query) use ($fromdate, $todate, $users) {
                if (!empty($fromdate)) {
                    $query->whereDate('time', '>=', date('Y-m-d', strtotime($fromdate)));
                }
                if (!empty($todate)) {
                    $query->whereDate('time', '<=', date('Y-m-d', strtotime($todate)));
                }
                $query->whereIn('userid', $users);
            })
            ->select('id', 'userid', 'customerid', 'address', 'description', 'type', 'time')
            ->latest()
            ->get();

        return response()->json($data);
    }

    public function secondary_dashboard_sales(Request $request)
    {
        $retailers = Customers::where('customertype', '2')->get();
        $dealers_and_distibutors = Customers::where('customertype', [3, 4])->get();
        $sales_persons = User::latest()->get();
        $products = Product::latest()->get();;
        $users = User::latest()->get();
        $branches = Branch::latest()->get();
        $divisions = Division::latest()->get();
        $currentYear = Carbon::now()->year;
        $years = range($currentYear - 2, $currentYear + 2);

        $orders = Order::with(['buyers', 'orderdetails', 'getuserdetails', 'getsalesdetail'])->get();

        abort_if(Gate::denies('dashboard_secondary_sales_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return view('secondary_dashboard.index', compact('branches', 'years', 'sales_persons', 'divisions', 'retailers', 'dealers_and_distibutors', 'products'));
    }

    public function secondary_dashboard_sales_list(Request $request)
    {

        $query = OrderDetails::with(['orders', 'orders.sellers', 'orders.buyers', 'orders.createdbyname', 'orders.getuserdetails.getdivision', 'orders.buyers.customeraddress.cityname', 'orders.buyers.customeraddress.statename', 'products', 'products.productpriceinfo', 'orders.getuserdetails.getbranch', 'orders.sellers.customeraddress.cityname', 'orders.createdbyname.getbranch', 'orders.createdbyname.getbranch'])->where(function ($query) use ($request) {
            $query->whereHas('orders', function ($q) {
                if (!Auth::user()->hasRole('superadmin') && !Auth::user()->hasRole('Admin')) {
                    $userids = getUsersReportingToAuth();
                    $customer_ids = Customers::whereIn('executive_id', $userids)->orWhereIn('created_by', $userids)->pluck('id');
                    $q->whereIn('buyer_id', $customer_ids)
                        ->orWhereIn('seller_id', $customer_ids);
                }
            });

            if ($request->month && $request->month != '' && $request->month != null && $request->financial_year && $request->financial_year != '' && $request->financial_year != null) {

                $f_year_array = explode('-', $request->financial_year);

                if ($request->month == 'Jan' || $request->month == 'Feb' || $request->month == 'Mar') {
                    $currentYear = $f_year_array[1];
                    $startDate = Carbon::createFromFormat('Y-M', "$currentYear-$request->month")->startOfMonth();
                    $endDate = Carbon::createFromFormat('Y-M', "$currentYear-$request->month")->endOfMonth();
                    $startDateFormatted = $startDate->toDateString();
                    $endDateFormatted = $endDate->toDateString();
                } else {
                    $currentYear = $f_year_array[0];
                    $startDate = Carbon::createFromFormat('Y-M', "$currentYear-$request->month")->startOfMonth();
                    $endDate = Carbon::createFromFormat('Y-M', "$currentYear-$request->month")->endOfMonth();
                    $startDateFormatted = $startDate->toDateString();
                    $endDateFormatted = $endDate->toDateString();
                }

                $query->whereHas('orders', function ($q) use ($startDateFormatted, $endDateFormatted) {
                    $q->whereDate('order_date', '>=', $startDateFormatted)
                        ->whereDate('order_date', '<=', $endDateFormatted);
                });
            }


            if ($request->branch_id && $request->branch_id != '' && $request->branch_id != null) {
                $branchIds = User::where('branch_id', $request->branch_id)->pluck('id');

                $query->whereHas('orders', function ($q) use ($branchIds) {
                    $q->whereIn('orders.created_by', $branchIds);
                });
            }

            if ($request->dealer_id && $request->dealer_id != '' && $request->dealer_id != null) {
                $dealerIds = Customers::where('id', $request->dealer_id)->pluck('id');

                $query->whereHas('orders', function ($q) use ($dealerIds) {
                    $q->whereIn('orders.seller_id', $dealerIds);
                });
            }

            // if($request->user_id && $request->user_id != '' && $request->user_id != null){
            //     $userIds = User::where('id', $request->user_id)->pluck('id');
            //     $query->whereIn('se',$userIds);
            // }

            if ($request->executive_id && $request->executive_id != '' && $request->executive_id != null) {
                $executiveIds = User::where('id', $request->executive_id)->pluck('id');

                $query->whereHas('orders', function ($q) use ($executiveIds) {
                    $q->whereIn('orders.created_by', $executiveIds);
                });
            }

            if ($request->retailer_id && $request->retailer_id != '' && $request->retailer_id != null) {
                $buyerIds = User::where('id', $request->retailer_id)->pluck('id');

                $query->whereHas('orders', function ($q) use ($buyerIds) {
                    $q->whereIn('orders.buyer_id', $buyerIds);
                });
                // $query->whereIn('buyer_id',$buyerIds);
            }

            if ($request->division_id && $request->division_id != '' && $request->division_id != null) {
                $userIds = User::where('division_id', $request->division_id)->pluck('id')->toArray();

                $query->whereHas('orders', function ($q) use ($userIds) {
                    $q->whereIn('orders.created_by', $userIds);
                });
            }

            if ($request->product_model && $request->product_model != '' && $request->product_model != null) {
                $productIds = Product::where('id', $request->product_model)->pluck('id')->toArray();
                $query->whereIn('product_id', $productIds);
            }

            if ($request->new_group && $request->new_group != '') {
                $productIds = Product::where('id', $request->new_group)->pluck('id')->toArray();
                $query->whereIn('product_id', $productIds);
            }

            if ($request->financial_year && $request->financial_year != '' && $request->financial_year != null) {

                $f_year_array = explode('-', $request->financial_year);
                $financial_year_start = $f_year_array[0] . '-04-01';
                $financial_year_end = $f_year_array[1] . '-03-31';

                $query->whereHas('orders', function ($q) use ($financial_year_start, $financial_year_end) {
                    $q->where('order_date', '>=', $financial_year_start)
                        ->where('order_date', '<=', $financial_year_end);
                });
            }

            if ($request->min_range && $request->min_range != '' && $request->min_range != null && $request->max_range && $request->max_range != '' && $request->max_range != null) {
                $query->whereBetween('points', [$request->min_range, $request->max_range]);
            }
        })->orderBy('id', 'asc');

        return Datatables::of($query)
            ->addIndexColumn()
            ->addColumn('order_date', function ($query) {
                return date('d/m/Y', strtotime($query->orders->order_date)) ?? '';
            })
            ->addColumn('month', function ($query) {
                return date('M Y', strtotime($query->orders->order_date)) ?? '';
            })
            ->addColumn('total_qty', function ($query) {
                return $query->sum('quantity') ?? '';
            })
            ->addColumn('total', function ($query) {
                return $query->products->productpriceinfo->gst ?? '';
            })
            ->addColumn('gst_amount', function ($query) {
                $tax = $query->products->productpriceinfo->gst;
                $new_amount = $query->line_total;

                $gst = number_format((float)(($query->line_total * ($tax / 100))), 2, '.', '');
                // $gst = ($query->line_total* ($tax/100));

                return $gst;
            })
            ->addColumn('total_amount', function ($query) {
                $net_amount = $query->line_total;
                $gst_amount = $query->line_total * ($query->products->productpriceinfo->gst / 100);

                $total_amount = number_format((float)(($net_amount + $gst_amount)), 2, '.', '');

                return $total_amount;
            })
            ->rawColumns(['order_date', 'month', 'total', 'gst_amount', 'total_amount'])
            ->make(true);
    }

    public function secondarySalesKpiData(Request $request)
    {
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);

        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }

        // $orderDetails = OrderDetails::with(['orders','products','productdetails','orders.buyers'])->get();

        $orderDetails = OrderDetails::with(['orders', 'orders.sellers', 'orders.buyers', 'orders.createdbyname', 'orders.getuserdetails.getdivision', 'orders.buyers.customeraddress.cityname', 'orders.buyers.customeraddress.statename', 'products', 'products.productpriceinfo', 'orders.getuserdetails.getbranch', 'orders.sellers.customeraddress.cityname', 'orders.createdbyname.getbranch']);

        if ($request->user_id && $request->user_id != '' && $request->user_id != null) {
            $usersIds = User::where('id', $request->user_id)->where('sales_type', 'Secondary')->pluck('id');
        } else {
            $usersIds = User::with('attendance_details')->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->branch_id && $request->branch_id != '' && $request->branch_id != null) {
            $usersIds = User::where('branch_id', $request->branch_id)->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->division_id && $request->division_id != '' && $request->division_id != null) {
            $usersIds = User::where('division_id', $request->division_id)->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->financial_year && $request->financial_year != '' && $request->financial_year != null) {
            $f_year_array = explode('-', $request->financial_year);

            $financial_year_start = $f_year_array[0] . '-04-01';
            $financial_year_end = $f_year_array[1] . '-03-31';

            $orderDetails->whereHas('orders', function ($query) use ($financial_year_end) {
                $query->where('order_date', '>=', $financial_year_start)
                    ->where('order_date', '<=', $financial_year_end);
            });
        }


        if ($request->month && $request->month != '' && $request->month != null) {
            $orderDetails->where('month', $request->month);
        }

        // user with secondary sales type
        $employeeIds = EmployeeDetail::whereIn('user_id', $usersIds)->pluck('customer_id');
        $customerIds = Customers::whereIn('id', $employeeIds)->pluck('id');

        $registeredRetailerCount = $customerIds->count();

        $activeRetailerCount = $orderDetails->whereHas('orders', function ($query) use ($customerIds) {
            $query->whereIn('buyer_id', $customerIds);
        })->count();

        $activeRetailerPercent = 0;
        if ($registeredRetailerCount > 0) {
            $activeRetailerPercent = number_format((float)(($activeRetailerCount / $registeredRetailerCount) * 100), 2, '.', '');
        }

        $transactionHistory = TransactionHistory::with('customer')->get();

        $nosOfRetailerRegistredSaarthi = $transactionHistory->whereIn('customer_id', $customerIds)->groupBy('customer_id')->count();

        $nosOfRetailerRegistredSaarthiPercent = 0;
        if ($registeredRetailerCount > 0) {
            $nosOfRetailerRegistredSaarthiPercent =  number_format((float)(($nosOfRetailerRegistredSaarthi / $registeredRetailerCount) * 100), 2, '.', '');
        }

        $orderTarget = SalesTargetUsers::where('type', 'secondary')->whereIn('user_id', $customerIds)->sum('target');

        $orderAchievement = $orderDetails->where(function ($query) use ($customerIds) {
            $query->whereHas('orders', function ($subquery) use ($customerIds) {
                $subquery->whereIn('buyer_id', $customerIds);
            });
        })->sum('line_total');

        $achievementPercent = 0;
        if ($orderTarget > 0) {
            $achievementPercent = number_format((float)(($orderAchievement / $orderTarget) * 100), 2, '.', '');
        }

        $attendanceCount = Attendance::whereIn('user_id', $usersIds)->groupBy('user_id')->count();
        $totalUsers = $usersIds->count();

        $avgWorkingDays = 0;
        if ($totalUsers > 0) {
            $avgWorkingDays = number_format((float)($attendanceCount / $totalUsers));
        }

        $totalOrders = $orderDetails->where(function ($query) use ($usersIds) {
            $query->whereHas('orders', function ($subquery) use ($usersIds) {
                $subquery->whereIn('buyer_id', $usersIds);
            });
        })->count();

        $averageVisits = VisitReport::whereIn('user_id', $usersIds)->count();


        $perDayAverageSales = ($avgWorkingDays > 0) ? number_format((float)($totalOrders / $avgWorkingDays)) : '0';
        $perDayAverageVisit = ($averageVisits > 0) ?  number_format((float)($totalOrders / $averageVisits)) : '0';
        $data['registeredRetailerCount'] = $registeredRetailerCount;
        $data['activeRetailerCount'] = $activeRetailerCount;
        $data['activeRetailerPercent'] = $activeRetailerPercent;
        $data['nosOfRetailerRegistredSaarthi'] = $nosOfRetailerRegistredSaarthi;
        $data['nosOfRetailerRegistredSaarthiPercent'] = $nosOfRetailerRegistredSaarthiPercent;

        $data['orderTarget'] = $orderTarget;
        $data['orderAchievement'] = $orderAchievement;
        $data['achievementPercent'] = $achievementPercent;
        $data['perDayAverageSales'] = $perDayAverageSales;
        $data['perDayAverageVisit'] = $perDayAverageVisit;

        return response()->json($data);
    }

    public function primary_sales_template(Request $request)
    {
        abort_if(Gate::denies('primary_sales_template'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new PrimarySalesTemplate, 'primary_sales_template.xlsx');
    }

    public function primary_sales_download(Request $request)
    {
        abort_if(Gate::denies('primary_sales_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new PrimarySalesExport($request), 'primary_sales.xlsx');
    }

    public function primary_sales_upload(Request $request)
    {
        abort_if(Gate::denies('primary_sales_upload'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        Excel::import(new PrimarySalesImport, request()->file('import_file'));

        return back()->with('success', 'Primary Sales Import successfully !!');
    }

    public function primary_dashboard_sales_list(Request $request)
    {

        $query = PrimarySales::query();

        if ($request->user_id && $request->user_id != '' && $request->user_id != null) {
            $usersIds = User::where('id', $request->user_id)->where('sales_type', 'Secondary')->pluck('id');
        } else {
            $usersIds = User::with('attendance_details')->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->branch_id && $request->branch_id != '' && $request->branch_id != null) {
            $query->where('final_branch', $request->branch_id);
        }

        if ($request->division_id && $request->division_id != '' && count($request->division_id) > 0) {
            $query->whereIn('division', $request->division_id);
        }
        $role = Role::find(29);
        if ($role && auth()->user()->hasRole($role->name)) {
            $child_customer = ParentDetail::where('parent_id', auth()->user()->customerid)
                ->pluck('customer_id')
                ->push(auth()->user()->customerid);
            $query->whereIn('customer_id', $child_customer);
        }
        if ($request->dealer_id && $request->dealer_id != '' && $request->dealer_id != null) {
            $query->where('dealer', 'like', '%' . $request->dealer_id . '%');
        }

        if ($request->product_model && $request->product_model != '' && $request->product_model != null) {
            $query->where('product_name', $request->product_model);
        }

        if ($request->new_group && $request->new_group != '' && $request->new_group != null) {
            $query->where('new_group', $request->new_group);
        }

        if ($request->executive_id && $request->executive_id != '' && $request->executive_id != null) {
            $query->where('sales_person', $request->executive_id);
        }

        if ($request->financial_year && $request->financial_year != '' && $request->financial_year != null) {
            $f_year_array = explode('-', $request->financial_year);

            $financial_year_start = $f_year_array[0] . '-04-01';
            $financial_year_end = $f_year_array[1] . '-03-31';

            $query->where(function ($q) use ($f_year_array, $financial_year_start, $financial_year_end) {
                $q->where('invoice_date', '>=', $financial_year_start)
                    ->where('invoice_date', '<=', $financial_year_end);;
            });
        }

        if ($request->month && $request->month != '' && count($request->month) > 0 && $request->financial_year && $request->financial_year != '' && $request->financial_year != null) {

            $f_year_array = explode('-', $request->financial_year);

            if (in_array('Jan', $request->month) || in_array('Feb', $request->month) || in_array('Mar', $request->month)) {
                $currentYear = $f_year_array[1];
                $monthNumbers = array_map(function ($month) {
                    return Carbon::parse($month)->month;
                }, $request->month);

                // Get the first month number and the last month number
                $firstMonthNumber = min($monthNumbers);
                $lastMonthNumber = max($monthNumbers);

                // Create Carbon instances for the first and last dates
                $firstDate = Carbon::createFromDate($currentYear, $firstMonthNumber, 1)->startOfMonth();
                $lastDate = Carbon::createFromDate($currentYear, $lastMonthNumber, 1)->endOfMonth();
                $startDateFormatted = $firstDate->toDateString();
                $endDateFormatted = $lastDate->toDateString();
            } else {
                $currentYear = $f_year_array[0];
                $monthNumbers = array_map(function ($month) {
                    return Carbon::parse($month)->month;
                }, $request->month);

                // Get the first month number and the last month number
                $firstMonthNumber = min($monthNumbers);
                $lastMonthNumber = max($monthNumbers);

                // Create Carbon instances for the first and last dates
                $firstDate = Carbon::createFromDate($currentYear, $firstMonthNumber, 1)->startOfMonth();
                $lastDate = Carbon::createFromDate($currentYear, $lastMonthNumber, 1)->endOfMonth();
                $startDateFormatted = $firstDate->toDateString();
                $endDateFormatted = $lastDate->toDateString();
            }

            $query->where(function ($q) use ($startDateFormatted, $endDateFormatted) {
                $q->where('invoice_date', '>=', $startDateFormatted)
                    ->where('invoice_date', '<=', $endDateFormatted);;
            });
        }

        return Datatables::of($query)
            ->addIndexColumn()
            ->addColumn('invoice_date', function ($query) {
                return date('d/M/Y', strtotime($query->invoice_date));
            })
            ->rawColumns(['invoice_date'])
            ->make(true);
    }

    /*
    Secondary sales total order value and quantity
    */

    public function total_order_value(Request $request)
    {
        $orderDetails = OrderDetails::with(['orders', 'orders.sellers', 'orders.buyers', 'orders.createdbyname', 'orders.getuserdetails.getdivision', 'orders.buyers.customeraddress.cityname', 'orders.buyers.customeraddress.statename', 'products', 'products.productpriceinfo', 'orders.getuserdetails.getbranch', 'orders.sellers.customeraddress.cityname', 'orders.createdbyname.getbranch']);

        $totalOrderValue = $orderDetails->get()->SUM('line_total');
        $totalOrderQty = $orderDetails->get()->SUM('quantity');
        $totalOrders = $orderDetails->groupBy('order_id')->count();

        if ($request->branch_id && $request->branch_id != '' && $request->branch_id != null) {
            $branchIds = User::where('branch_id', $request->branch_id)->pluck('id');

            $totalOrderValue = $orderDetails->whereHas('orders', function ($q) use ($branchIds) {
                $q->whereIn('created_by', $branchIds);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($q) use ($branchIds) {
                $q->whereIn('created_by', $branchIds);
            })->get()->SUM('quantity');
            $totalOrders = $orderDetails->whereHas('orders', function ($q) use ($branchIds) {
                $q->whereIn('created_by', $branchIds);
            })->get()->count();
        }

        if ($request->division_id && $request->division_id != '' && $request->division_id != null) {

            $divisionIds = User::where('division_id', $request->division_id)->pluck('id');

            $totalOrderValue = $orderDetails->whereHas('orders', function ($q) use ($divisionIds) {
                $q->whereIn('created_by', $divisionIds);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($q) use ($divisionIds) {
                $q->whereIn('created_by', $divisionIds);
            })->get()->SUM('quantity');

            $totalOrders = $orderDetails->whereHas('orders', function ($q) use ($divisionIds) {
                $q->whereIn('created_by', $divisionIds);
            })->pluck('id')->count();
        }

        if ($request->financial_year && $request->financial_year != '' && $request->financial_year != null) {

            $f_year_array = explode('-', $request->financial_year);

            $financial_year_start = $f_year_array[0] . '-04-01';
            $financial_year_end = $f_year_array[1] . '-03-31';

            $totalOrderValue = $orderDetails->whereHas('orders', function ($query) use ($financial_year_start, $financial_year_end) {
                $query->where('order_date', '>=', $financial_year_start)
                    ->where('order_date', '<=', $financial_year_end);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($query) use ($financial_year_start, $financial_year_end) {
                $query->where('order_date', '>=', $financial_year_start)
                    ->where('order_date', '<=', $financial_year_end);
            })->get()->SUM('quantity');
        }

        if ($request->month && $request->month != '' && $request->month != null) {
            $month = $request->month;
            $totalOrderValue = $orderDetails->whereHas('orders', function ($query) use ($month) {
                $query->whereMonth('order_date', '=', $month);
            })->get();
            $totalOrderQty = $orderDetails->whereHas('orders', function ($query) use ($month) {
                $query->whereMonth('order_date', '=', $month);
            })->get();
        }

        if ($request->dealer_id && $request->dealer_id != '' && $request->dealer_id != null) {
            $dealerIds = Customers::where('id', $request->dealer_id)->pluck('id');

            $totalOrderValue = $orderDetails->whereHas('orders', function ($q) use ($dealerIds) {
                $q->whereIn('orders.seller_id', $dealerIds);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($q) use ($dealerIds) {
                $q->whereIn('orders.seller_id', $dealerIds);
            })->get()->SUM('quantity');
        }

        if ($request->executive_id && $request->executive_id != '' && $request->executive_id != null) {
            $executiveIds = User::where('id', $request->executive_id)->pluck('id');

            $totalOrderValue = $orderDetails->whereHas('orders', function ($q) use ($executiveIds) {
                $q->whereIn('orders.created_by', $executiveIds);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($q) use ($executiveIds) {
                $q->whereIn('orders.created_by', $executiveIds);
            })->get()->SUM('quantity');
        }

        // if($request->user_id && $request->user_id != '' && $request->user_id != null){
        //     $userIds = User::where('id', $request->user_id)->pluck('id');
        //     $query->whereIn('se',$userIds);
        // }

        if ($request->retailer_id && $request->retailer_id != '' && $request->retailer_id != null) {
            $buyerIds = User::where('id', $request->retailer_id)->pluck('id');

            $totalOrderValue = $orderDetails->whereHas('orders', function ($q) use ($buyerIds) {
                $q->whereIn('orders.buyer_id', $buyerIds);
            })->get()->SUM('line_total');

            $totalOrderQty = $orderDetails->whereHas('orders', function ($q) use ($buyerIds) {
                $q->whereIn('orders.buyer_id', $buyerIds);
            })->get()->SUM('quantity');
        }

        if ($request->product_model && $request->product_model != '' && $request->product_model != null) {
            $productIds = Product::where('id', $request->product_model)->pluck('id')->toArray();
            $totalOrderValue = $orderDetails->whereIn('product_id', $productIds)->get()->SUM('line_total');
            $totalOrderQty = $orderDetails->whereIn('product_id', $productIds)->get()->SUM('quantity');
        }

        if ($request->new_group && $request->new_group != '') {
            $productIds = Product::where('id', $request->new_group)->pluck('id')->toArray();
            $totalOrderValue = $orderDetails->whereIn('product_id', $productIds)->get()->SUM('line_total');
            $totalOrderQty = $orderDetails->whereIn('product_id', $productIds)->get()->SUM('quantity');
        }

        $data['total_order_value'] = $totalOrderValue;
        $data['total_order_qty'] = $totalOrderQty;
        $data['total_order'] = $totalOrders;

        return response()->json($data);
    }

    public function eloficSecondarySalesDashboard(Request $request)
    {
        return $this->eloficCachedJson($request, 'secondary', 300, fn () => $this->eloficSecondarySalesData($request));
    }

    private function eloficSecondarySalesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $activeFrom = Carbon::parse($todate)->subMonths(12)->toDateString();

        // Secondary sales source: order_details.line_total joined to orders by order_id.
        // This follows the existing secondary dashboard total_order_value() calculation.
        // One grouped query gives the period total and the monthly split
        $secondaryMonthly = $this->eloficSecondaryMonthly($fromdate, $todate, $zoneId);
        $achievement = (float) array_sum($secondaryMonthly);
        $target = $this->eloficTargetTotal($fromdate, $todate, $zoneId);

        $registrations = DB::table('secondary_customers as sc');
        if ($zoneId && $this->efHasColumn('secondary_customers', 'created_by')) {
            $registrations->join('users as scu', 'scu.id', '=', 'sc.created_by')
                ->where('scu.branch_id', $zoneId);
        }
        $scopeIds = $this->eloficScopeUserIds();
        $distributorId = $this->efDistributorId();
        if ($distributorId !== null) {
            $registrations->where('sc.distributor_name', $distributorId);
        } elseif ($scopeIds !== null) {
            if ($this->efHasColumn('secondary_customers', 'created_by')) {
                $registrations->whereIn('sc.created_by', $scopeIds);
            } else {
                $registrations->whereRaw('1 = 0');
            }
        }
        $totalRegistrations = (int) (clone $registrations)->count();
        $breakdown = (clone $registrations)
            ->selectRaw("UPPER(sc.type) as type, COUNT(*) as total")
            ->groupBy(DB::raw('UPPER(sc.type)'))
            ->get()
            ->keyBy('type');

        $activeBreakdown = DB::table('secondary_customers as sc')
            ->join('orders as o', 'o.buyer_id', '=', 'sc.id')
            ->whereBetween('o.order_date', [$activeFrom, $todate])
            ->whereNull('o.deleted_at');

        if ($zoneId) {
            $activeBreakdown->join('users as zu', 'zu.id', '=', 'o.created_by')
                ->where('zu.branch_id', $zoneId);
        }
        if ($distributorId !== null) {
            $activeBreakdown->where('sc.distributor_name', $distributorId)->where('o.seller_id', $distributorId)
                ->where(fn ($t) => $t->whereNull('o.seller_type')->orWhere('o.seller_type', '!=', 'RETAILER'));
        } elseif ($scopeIds !== null) {
            $activeBreakdown->whereIn('o.created_by', $scopeIds);
        }

        $activeBreakdown = $activeBreakdown
            ->selectRaw("UPPER(sc.type) as type, COUNT(DISTINCT sc.id) as active")
            ->groupBy(DB::raw('UPPER(sc.type)'))
            ->pluck('active', 'type');

        $types = [
            'RETAILER' => 'Retailers',
            'MECHANIC' => 'Mechanics',
            'GARAGE' => 'Garages',
            'WORKSHOP' => 'Workshops',
        ];
        $customerBreakdown = collect($types)->map(function ($label, $key) use ($breakdown, $activeBreakdown) {
            $total = (int) optional($breakdown->get($key))->total;
            $active = (int) ($activeBreakdown[$key] ?? 0);
            return [
                'type' => $label,
                'total' => $total,
                'active' => $active,
                'inactive' => max($total - $active, 0),
                'activePercent' => $total > 0 ? round(($active / $total) * 100) : 0,
            ];
        })->values();
        $activeCustomers = (int) $customerBreakdown->sum('active');

        $topCustomers = $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)
            ->leftJoin('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
            ->leftJoin('states as st', 'st.id', '=', 'sc.state_id')
            ->leftJoin('cities as ct', 'ct.id', '=', 'sc.city_id')
            ->selectRaw("COALESCE(NULLIF(sc.shop_name, ''), NULLIF(sc.owner_name, ''), CONCAT('Customer #', o.buyer_id)) as label, COALESCE(NULLIF(st.state_name, ''), '-') as state, COALESCE(ct.city_name, '') as city, SUM(od.line_total) as value, COUNT(DISTINCT o.id) as orders")
            ->groupBy('o.buyer_id', 'sc.shop_name', 'sc.owner_name', 'st.state_name', 'ct.city_name')
            ->orderByDesc('value')
            ->limit(10)
            ->get();

        $monthlySales = $this->eloficMonthlyBuckets($fromdate, $todate)->map(function ($bucket) use ($zoneId, $secondaryMonthly) {
            return [
                'label' => $bucket['label'],
                'achievement' => $secondaryMonthly[substr($bucket['from'], 0, 7)] ?? 0.0,
                'target' => $this->eloficTargetTotal($bucket['from'], $bucket['to'], $zoneId),
            ];
        });

        $salesTrend = $monthlySales->map(fn ($item) => [
            'label' => $item['label'],
            'value' => $item['achievement'],
        ]);

        // 3 financial years x 12 months from a single grouped query (was 36 queries)
        $yoyGrowth = $this->eloficYoySeries($todate, fn ($from, $to) => $this->eloficSecondaryMonthly($from, $to, $zoneId));

        $zoneSales = $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)
            ->leftJoin('users as u', 'u.id', '=', 'o.created_by')
            ->leftJoin('branches as b', 'b.id', '=', 'u.branch_id')
            ->selectRaw("b.id as branch_id, COALESCE(NULLIF(b.branch_name, ''), 'Unassigned') as label, SUM(od.line_total) as achievement")
            ->groupBy('b.id', 'label')
            ->get()
            ->keyBy('branch_id');

        $zoneBranches = DB::table('branches')
            ->where('active', 'Y')
            ->when($zoneId, fn ($query) => $query->where('id', $zoneId))
            ->when($scopeIds !== null, fn ($query) => $query->whereIn('id', $this->eloficScopeBranchIds()))
            ->orderBy('branch_name')
            ->get(['id', 'branch_name']);

        $zoneWiseSales = $zoneBranches->map(function ($branch) use ($fromdate, $todate, $zoneSales) {
                $sales = $zoneSales->get($branch->id);
                return [
                    'label' => $branch->branch_name,
                    'achievement' => (float) optional($sales)->achievement,
                    'target' => $this->eloficTargetTotal($fromdate, $todate, (int) $branch->id),
                ];
            })
            ->values();

        $zoneWiseTarget = $zoneWiseSales;

        // all states by secondary sale (buyer's state); orders without a mapped state go to "Unmapped"
        // previous comparable period for the trend line (same dates last month / last FY / preceding range)
        [$prevFrom, $prevTo, $prevLabel] = $this->eloficPreviousPeriod($request, $fromdate, $todate);
        $secondaryStates = fn (string $f, string $t) => $this->eloficOrderDetailsBase($f, $t, $zoneId)
            ->leftJoin('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
            ->leftJoin('states as st', 'st.id', '=', 'sc.state_id')
            ->groupBy('st.id', 'st.state_name')
            ->selectRaw('st.id, st.state_name, SUM(od.line_total) as value, COUNT(DISTINCT o.id) as orders, COUNT(DISTINCT o.buyer_id) as customers')
            ->get()
            ->keyBy(fn ($r) => (string) ($r->id ?? ''));
        $curStates = $secondaryStates($fromdate, $todate);
        $prevStates = $secondaryStates($prevFrom, $prevTo);
        $universe = $this->eloficStateUniverse('secondary');
        $stateWiseSales = $curStates->keys()->merge($prevStates->keys())->merge($universe->keys())->map(fn ($k) => (string) $k)->unique()
            ->map(function ($key) use ($curStates, $prevStates, $universe) {
                $cur = $curStates->get($key);
                $prev = $prevStates->get($key);
                $name = optional($cur ?? $prev)->state_name ?? $universe->get($key);
                return [
                    'id' => $key !== '' ? (string) $key : null,
                    'label' => $key !== '' ? $this->eloficStateLabel($name) : 'Unmapped',
                    'value' => (float) optional($cur)->value,
                    'prev' => (float) optional($prev)->value,
                    'orders' => (int) optional($cur)->orders,
                    'customers' => (int) optional($cur)->customers,
                ];
            })
            // every state stays (zero bar); "Unmapped" only when it has a sale
            ->filter(fn ($r) => $r['id'] !== null || $r['value'] > 0 || $r['prev'] > 0)
            ->sortByDesc(fn ($r) => [$r['value'], $r['prev']])
            ->values();

        // default state for the state-wise trend card: highest secondary sale in the period
        $topState = $stateWiseSales->first(fn ($r) => $r['id'] !== null && $r['value'] > 0);

        return [
            'periodLabel' => $periodLabel,
            'source' => 'orders + order_details.line_total',
            'topState' => $topState ? ['id' => $topState['id'], 'label' => $topState['label'], 'code' => 'State'] : null,
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => [
                'totalRegistrations' => $totalRegistrations,
                'activeCustomers' => $activeCustomers,
                'secondarySalesAchievement' => $achievement,
                'secondarySalesTarget' => $target,
                'overallAchievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
            ],
            'customerBreakdown' => $customerBreakdown,
            'charts' => [
                'topCustomers' => $topCustomers,
                'salesVsTarget' => $zoneWiseTarget,
                'salesTrend' => $salesTrend,
                'yoyGrowth' => $yoyGrowth,
                'regionWiseSales' => $zoneWiseSales,
                'stateWiseSales' => $stateWiseSales,
                'stateWisePrevLabel' => $prevLabel,
            ],
        ];
    }

    /** Every state name present in SAP primary sales (customer_state), cached for an hour. */
    private function eloficSapStateNames(): array
    {
        if (!$this->efHasTable('sap_primary_sales')) {
            return [];
        }
        return Cache::remember('dashboard:sap_primary_states', 3600, fn () => DB::table('sap_primary_sales')
            ->whereNotNull('customer_state')->whereRaw("TRIM(customer_state) <> ''")
            ->selectRaw('DISTINCT TRIM(customer_state) as state')
            ->orderBy('state')
            ->pluck('state')
            ->all());
    }

    /**
     * Every state for the all-states charts, so states without a sale still get a (zero) bar: [key => name].
     * secondary: key = states.id (active Indian states); primary: key = lower-cased SAP customer_state.
     */
    private function eloficStateUniverse(string $source)
    {
        if ($source === 'primary') {
            return collect($this->eloficSapStateNames())->mapWithKeys(fn ($n) => [mb_strtolower($n) => $n]);
        }
        return DB::table('states')
            ->whereNull('deleted_at')
            ->where('active', 'Y')
            ->where(fn ($q) => $q->where('country_id', 1)->orWhereNull('country_id'))
            ->pluck('state_name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name]);
    }

    /** Display name of a state: SAP / master data mixes "MAHARASHTRA" and "Gujarat", show both as "Maharashtra", "Gujarat". */
    private function eloficStateLabel(?string $name): string
    {
        $label = mb_convert_case(mb_strtolower(trim((string) $name)), MB_CASE_TITLE, 'UTF-8');
        return preg_replace_callback('/(?<=\s)(And|Of|The)(?=\s)/u', fn ($m) => strtolower($m[1]), $label);
    }

    /** Secondary order lines whose buyer is a secondary customer, with the customer's state (states.id via sc.state_id). */
    private function eloficSecondaryStateBase(string $fromdate, string $todate, ?int $zoneId = null)
    {
        return $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)
            ->join('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
            ->join('states as st', 'st.id', '=', 'sc.state_id');
    }

    /** State picker for the state-wise secondary trend: states by name, with their secondary sale in the selected period. */
    public function eloficSecondaryStateSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $all = $request->boolean('all'); // dropdown: every state, highest secondary sale first
        if (!$all && mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }
        [$fromdate, $todate] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        $states = DB::table('states')
            ->whereNull('deleted_at')
            ->when(!$all, fn ($q) => $q->where('state_name', 'like', $like)
                ->orderByRaw('CASE WHEN state_name LIKE ? THEN 0 ELSE 1 END', [$term . '%'])
                ->limit(10))
            ->orderBy('state_name')
            ->get(['id', 'state_name']);
        if ($states->isEmpty()) {
            return response()->json(['results' => []]);
        }

        $sales = $this->eloficSecondaryStateBase($fromdate, $todate, $zoneId)
            ->whereIn('st.id', $states->pluck('id')->all())
            ->groupBy('st.id')
            ->selectRaw('st.id, SUM(od.line_total) as value, COUNT(DISTINCT o.buyer_id) as customers')
            ->get()
            ->keyBy('id');

        return response()->json(['results' => $states->map(function ($st) use ($sales) {
            $row = $sales->get($st->id);
            $value = (float) optional($row)->value;
            return [
                'id' => (string) $st->id,
                'label' => $this->eloficStateLabel($st->state_name),
                'code' => 'State',
                'segment' => $value > 0
                    ? 'Rs. ' . number_format($value, 0) . ' · ' . (int) $row->customers . ' buying customers'
                    : 'No secondary sale in this period',
                'value' => $value,
            ];
        })->sortByDesc('value')->values()]);
    }

    /** Secondary sale trend of one state (buyer's state): day-wise up to 62 days, else month-wise. */
    public function eloficSecondaryStateTrend(Request $request)
    {
        $stateId = (int) $request->input('state_id');
        $stateName = $stateId ? DB::table('states')->where('id', $stateId)->value('state_name') : null;
        abort_if($stateName === null, 404, 'State not found');

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';

        $base = fn () => $this->eloficSecondaryStateBase($fromdate, $todate, $zoneId)->where('sc.state_id', $stateId);
        $rows = $base()
            ->selectRaw("DATE_FORMAT(o.order_date, '{$format}') as bucket, SUM(od.line_total) as value, SUM(od.quantity) as qty, COUNT(DISTINCT o.id) as orders, COUNT(DISTINCT o.buyer_id) as customers")
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');
        $info = $base()->selectRaw('COUNT(DISTINCT o.buyer_id) as customers, COUNT(DISTINCT o.id) as orders')->first();
        $allSecondary = (float) $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)->sum('od.line_total');

        $point = function (string $k, string $label) use ($rows) {
            $r = $rows[$k] ?? null;
            return ['label' => $label, 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'customers' => (int) ($r->customers ?? 0)];
        };
        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $points->push($point($d->format('Y-m-d'), $d->format('d M')));
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $points->push($point(substr($b['from'], 0, 7), $b['label']));
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => ['id' => (string) $stateId, 'label' => $this->eloficStateLabel($stateName), 'code' => 'Secondary sales (buyer state)'],
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'share' => $allSecondary > 0 ? round($total / $allSecondary * 100, 2) : 0,
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) ($info->orders ?? 0),
                'customers' => (int) ($info->customers ?? 0),
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    /** Product tab on secondary orders (orders / order_details). */
    public function eloficProductDashboard(Request $request)
    {
        return $this->eloficCachedJson($request, 'product', 300, fn () => $this->eloficProductData($request, 'secondary'));
    }

    /** "Primary Product" tab: same analytics on the SAP primary sales (Sales Management → Primary Sales). */
    public function eloficPrimaryProductDashboard(Request $request)
    {
        return $this->eloficCachedJson($request, 'product-primary', 300, fn () => $this->eloficProductData($request, 'primary'));
    }

    private function eloficProductSource(Request $request): string
    {
        return $request->input('source') === 'primary' ? 'primary' : 'secondary';
    }

    /**
     * One row per sold line, same columns for both sources, so every product chart is one query shape:
     *   pid, name, code, segment, ptype, value, qty, sale_date, doc (order / invoice), buyer, npd (0/1), launch_date
     * primary: segment = SAP "Material Group 1", ptype = SAP "Material group desc" (product category as fallback);
     * secondary: segment = product category / group, ptype = ''.
     * secondary: order_details × orders × products (value = line_total)
     * primary:   SAP lines; product master matched on product_code (else sap_code) = SAP Item code,
     *            items not in the master still count (pid "sap:<item code>", SAP description / material group).
     */
    private function eloficProductLines(string $source, string $fromdate, string $todate, ?int $zoneId)
    {
        $hasNpd = $this->efHasColumn('products', 'npd_excluded') && $this->efHasColumn('products', 'launch_date');
        $npdSql = $hasNpd ? 'CASE WHEN p.npd_excluded = 0 AND p.launch_date IS NOT NULL AND p.launch_date >= ? THEN 1 ELSE 0 END' : '0';
        $npdBindings = $hasNpd ? [\App\Models\Product::npdCutoff()->toDateTimeString()] : [];
        $launchSql = $hasNpd ? 'p.launch_date' : 'NULL';

        if ($source !== 'primary') {
            $lines = $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)
                ->join('products as p', 'p.id', '=', 'od.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                // buyer's state (states.id) for the product x state trend
                ->leftJoin('secondary_customers as sc_st', 'sc_st.id', '=', 'o.buyer_id')
                ->selectRaw("od.product_id as pid,
                    COALESCE(NULLIF(p.product_name, ''), CONCAT('Product #', od.product_id)) as name,
                    COALESCE(NULLIF(p.product_code, ''), '') as code,
                    COALESCE(NULLIF(c.category_name, ''), NULLIF(p.new_group, ''), '') as segment, '' as ptype,
                    od.line_total as value, od.quantity as qty, o.order_date as sale_date,
                    o.id as doc, o.buyer_id as buyer, sc_st.state_id as state, {$npdSql} as npd, {$launchSql} as launch_date", $npdBindings);

            return DB::query()->fromSub($lines, 'x');
        }

        $byCode = fn (string $column) => DB::table('products')
            ->selectRaw("TRIM({$column}) as k, MIN(id) as id")
            ->whereNull('deleted_at')->whereNotNull($column)->where($column, '<>', '')
            ->groupByRaw("TRIM({$column})");
        $hasSapCode = $this->efHasColumn('products', 'sap_code');

        $sap = DB::query()->fromSub(
            $this->eloficPrimarySalesBase($fromdate, $todate, $this->eloficDashboardZoneName($zoneId))->select('primary_sales.*'),
            'ps'
        )->leftJoinSub($byCode('product_code'), 'pm', 'pm.k', '=', 'ps.item_code');
        if ($hasSapCode) {
            $sap->leftJoinSub($byCode('sap_code'), 'pm2', 'pm2.k', '=', 'ps.item_code');
        }
        $pidSql = $hasSapCode ? 'COALESCE(pm.id, pm2.id)' : 'pm.id';
        $lines = $sap->leftJoin('products as p', 'p.id', '=', DB::raw($pidSql))
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw("COALESCE(CAST(p.id AS CHAR), CONCAT('sap:', ps.item_code)) as pid,
                COALESCE(NULLIF(p.product_name, ''), NULLIF(ps.item_description, ''), ps.item_code) as name,
                COALESCE(NULLIF(p.product_code, ''), ps.item_code, '') as code,
                COALESCE(NULLIF(ps.material_group_1, ''), NULLIF(c.category_name, ''), NULLIF(p.new_group, ''), '') as segment,
                COALESCE(NULLIF(ps.material_group_desc, ''), '') as ptype,
                ps.net_amount as value, ps.quantity as qty, ps.invoice_date as sale_date,
                ps.invoiceno as doc, ps.dealer_code as buyer, TRIM(ps.state) as state, {$npdSql} as npd, {$launchSql} as launch_date", $npdBindings);

        return DB::query()->fromSub($lines, 'x');
    }

    private function eloficProductData(Request $request, string $source = 'secondary'): array
    {
        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $base = fn () => $this->eloficProductLines($source, $fromdate, $todate, $zoneId);
        $hasNpd = $this->efHasColumn('products', 'npd_excluded') && $this->efHasColumn('products', 'launch_date');

        $ranking = fn () => $base()
            ->selectRaw('pid, MAX(name) as label, MAX(code) as code, MAX(segment) as segment, SUM(value) as value, SUM(qty) as qty, MAX(npd) as is_npd, MAX(launch_date) as launch_date')
            ->groupBy('pid');

        $npdSummary = ['sales' => 0, 'qty' => 0, 'skusSold' => 0, 'catalog' => 0];
        $topNpdByValue = $topNpdByQty = $bottomNpdByValue = $bottomNpdByQty = collect();
        if ($hasNpd) {
            $npdRanking = fn () => $ranking()->where('npd', 1);
            $topNpdByValue = $npdRanking()->orderByDesc('value')->limit(10)->get();
            $topNpdByQty = $npdRanking()->orderByDesc('qty')->orderByDesc('value')->limit(10)->get();
            // Bottom 10 = NPD products that sold something in the period, lowest first
            $bottomNpdByValue = $npdRanking()->havingRaw('SUM(value) > 0')->orderBy('value')->orderBy('qty')->limit(10)->get();
            $bottomNpdByQty = $npdRanking()->havingRaw('SUM(qty) > 0')->orderBy('qty')->orderBy('value')->limit(10)->get();

            $npdTotals = $base()->where('npd', 1)
                ->selectRaw('SUM(value) as amount, SUM(qty) as qty, COUNT(DISTINCT pid) as skus')
                ->first();
            $npdSummary = [
                'sales' => (float) ($npdTotals->amount ?? 0),
                'qty' => (float) ($npdTotals->qty ?? 0),
                'skusSold' => (int) ($npdTotals->skus ?? 0),
                'catalog' => (int) \App\Models\Product::npd()->where('active', 'Y')->whereNull('deleted_at')->count(),
            ];
        }

        $topProducts = $ranking()->orderByDesc('value')->limit(23)->get();
        $topProductsByQty = $ranking()->orderByDesc('qty')->orderByDesc('value')->limit(23)->get();
        $slowMoving = $ranking()->havingRaw('SUM(value) > 0')->orderBy('value')->limit(10)->get();

        $segmentWise = $base()
            ->selectRaw("COALESCE(NULLIF(segment, ''), 'Unassigned') as label, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT pid) as skus")
            ->groupBy('label')
            ->orderByDesc('value')
            ->get();

        // Primary: second view of the segment card = SAP "Material group desc" (type)
        $typeWise = $source === 'primary'
            ? $base()
                ->selectRaw("COALESCE(NULLIF(ptype, ''), 'Unassigned') as label, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT pid) as skus")
                ->groupBy('label')
                ->orderByDesc('value')
                ->get()
            : collect();

        $topSkuIds = $topProducts->take(10)->pluck('label')->values();

        $productTotals = $base()
            ->selectRaw('SUM(value) as amount, SUM(qty) as qty, COUNT(DISTINCT pid) as skus')
            ->first();
        $productSales = (float) ($productTotals->amount ?? 0);
        $productQty = (float) ($productTotals->qty ?? 0);
        $productsSold = (int) ($productTotals->skus ?? 0);
        $catalogQuery = DB::table('products')->whereNull('deleted_at');
        if ($this->efHasColumn('products', 'active')) {
            $catalogQuery->where('active', 'Y');
        }
        $catalogProducts = (int) $catalogQuery->count();
        if ($catalogProducts === 0) {
            $catalogProducts = (int) DB::table('products')->whereNull('deleted_at')->count();
        }

        $topSkuProducts = $topProducts->take(10);
        $buckets = $this->eloficMonthlyBuckets($fromdate, $todate);
        // Monthly sales of the top 10 SKUs in one grouped query
        $skuMonthly = [];
        if ($topSkuProducts->isNotEmpty()) {
            $base()->whereIn('pid', $topSkuProducts->pluck('pid')->all())
                ->selectRaw("pid, DATE_FORMAT(sale_date, '%Y-%m') as ym, SUM(value) as total")
                ->groupBy('pid', 'ym')
                ->get()
                ->each(function ($row) use (&$skuMonthly) {
                    $skuMonthly[(string) $row->pid][$row->ym] = (float) $row->total;
                });
        }
        $topSkuTrend = $topSkuProducts->map(function ($product) use ($buckets, $skuMonthly) {
            return [
                'label' => $product->label,
                'code' => (string) ($product->code ?? ''),
                'value' => (float) $product->value,
                'qty' => (float) $product->qty,
                'data' => $buckets->map(fn ($bucket) => [
                    'label' => $bucket['label'],
                    'value' => $skuMonthly[(string) $product->pid][substr($bucket['from'], 0, 7)] ?? 0.0,
                ])->values(),
            ];
        })->values();

        return [
            'periodLabel' => $periodLabel,
            'mode' => $source,
            'source' => $source === 'primary'
                ? 'sap_primary_sales.value_after_discount (+ products by item code)'
                : 'orders + order_details.line_total + products',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => [
                'productSales' => $productSales,
                'totalQuantity' => $productQty,
                'productsSold' => $productsSold,
                'catalogProducts' => $catalogProducts,
                'segments' => $segmentWise->count(),
                'topSegment' => optional($segmentWise->first())->label,
                'npdSales' => $npdSummary['sales'],
                'npdQuantity' => $npdSummary['qty'],
                'npdSkusSold' => $npdSummary['skusSold'],
                'npdCatalog' => $npdSummary['catalog'],
            ],
            'charts' => [
                'topProducts' => $topProducts,
                'topProductsByQty' => $topProductsByQty,
                'topNpdByValue' => $topNpdByValue,
                'topNpdByQty' => $topNpdByQty,
                'bottomNpdByValue' => $bottomNpdByValue,
                'bottomNpdByQty' => $bottomNpdByQty,
                'slowMovingProducts' => $slowMoving,
                'segmentWiseSales' => $segmentWise,
                'typeWiseSales' => $typeWise,
                'topSkuTrend' => $topSkuTrend,
                'topSkuLabels' => $topSkuIds,
            ],
        ];
    }

    /**
     * Product search for the "Top products" tile and the trend picker: any product (also ones not in
     * the top 23 or not sold in the period) by name / code / part no, with its figures for the period.
     * source=primary: figures from SAP, and SAP items missing in the product master are found too.
     */
    public function eloficProductSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $source = $this->eloficProductSource($request);
        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        if (mb_strlen($term) < 2) {
            if (!$request->boolean('all')) {
                return response()->json(['results' => []]);
            }
            // dropdown opened without typing: best-selling products of the selected period
            $top = $this->eloficProductLines($source, $fromdate, $todate, $zoneId)
                ->groupBy('pid')
                ->selectRaw('pid, MAX(name) as name, MAX(code) as code, MAX(segment) as segment, SUM(value) as value, SUM(qty) as qty')
                ->orderByDesc('value')
                ->limit(max(1, min((int) $request->input('limit', 50), 300)))
                ->get();
            return response()->json(['periodLabel' => $periodLabel, 'results' => $top->map(fn ($r) => [
                'id' => (string) $r->pid,
                'label' => (string) $r->name,
                'code' => (string) $r->code,
                'segment' => trim(implode(' · ', array_filter([(string) $r->segment, 'Rs. ' . number_format((float) $r->value, 0)]))),
                // raw figures for the Top products search list
                'seg' => (string) $r->segment,
                'value' => (float) $r->value,
                'qty' => (float) $r->qty,
            ])->values()]);
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        $searchable = array_values(array_filter(['product_name', 'product_code', 'part_no', 'sap_code', 'display_name'],
            fn ($c) => $this->efHasColumn('products', $c)));
        $hasNpd = $this->efHasColumn('products', 'npd_excluded') && $this->efHasColumn('products', 'launch_date');

        $products = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->whereNull('p.deleted_at')
            ->where(function ($q) use ($searchable, $like) {
                foreach ($searchable as $column) {
                    $q->orWhere('p.' . $column, 'like', $like);
                }
            })
            ->select(['p.id', 'p.product_name', 'p.product_code'])
            ->addSelect(DB::raw("COALESCE(NULLIF(c.category_name, ''), NULLIF(p.new_group, ''), '') as segment"))
            ->when($this->efHasColumn('products', 'part_no'), fn ($q) => $q->addSelect('p.part_no'))
            ->when($this->efHasColumn('products', 'sap_code'), fn ($q) => $q->addSelect('p.sap_code'))
            ->when($hasNpd, fn ($q) => $q->addSelect(['p.launch_date', 'p.npd_excluded']))
            // exact code match first, then name starting with the term
            ->orderByRaw('CASE WHEN p.product_code = ? THEN 0 WHEN p.product_name LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%'])
            ->orderBy('p.product_name')
            ->limit(10)
            ->get();

        $npdCutoff = $hasNpd ? \App\Models\Product::npdCutoff()->toDateTimeString() : null;
        $items = $products->map(fn ($p) => [
            'pid' => (string) $p->id,
            'label' => $p->product_name ?: ('Product #' . $p->id),
            'code' => (string) ($p->product_code ?? ''),
            'partNo' => (string) ($p->part_no ?? ''),
            'sapCode' => (string) ($p->sap_code ?? ''),
            'segment' => (string) $p->segment,
            'is_npd' => $hasNpd && !$p->npd_excluded && $p->launch_date && $p->launch_date >= $npdCutoff ? 1 : 0,
        ]);

        // Primary: SAP items that are not in the product master
        if ($source === 'primary' && $items->count() < 10 && $this->efHasTable('sap_primary_sales')) {
            $known = DB::table('products')->whereNull('deleted_at')->whereNotNull('product_code')->select('product_code');
            $sapOnly = DB::table('sap_primary_sales')
                ->where(fn ($q) => $q->where('item_code', 'like', $like)->orWhere('item_description', 'like', $like))
                ->whereNotIn('item_code', $known)
                ->when($this->efHasColumn('products', 'sap_code'), fn ($q) => $q->whereNotIn('item_code',
                    DB::table('products')->whereNull('deleted_at')->whereNotNull('sap_code')->select('sap_code')))
                ->groupBy('item_code')
                ->selectRaw("item_code, MAX(item_description) as name, COALESCE(MAX(NULLIF(material_group_1, '')), MAX(material_group_desc)) as segment")
                ->orderBy('item_code')
                ->limit(10 - $items->count())
                ->get();
            foreach ($sapOnly as $row) {
                $items->push(['pid' => 'sap:' . $row->item_code, 'label' => $row->name ?: $row->item_code, 'code' => (string) $row->item_code,
                    'partNo' => '', 'sapCode' => '', 'segment' => (string) ($row->segment ?? ''), 'is_npd' => 0]);
            }
        }

        if ($items->isEmpty() || $request->boolean('lite')) {
            // lite = only the list (trend chart picker)
            return response()->json(['periodLabel' => $periodLabel, 'results' => $items->map(fn ($i) => [
                'id' => $i['pid'], 'label' => $i['label'], 'code' => $i['code'], 'segment' => $i['segment'],
            ])->values()]);
        }

        $ids = $items->pluck('pid')->all();
        $base = fn () => $this->eloficProductLines($source, $fromdate, $todate, $zoneId);

        $stats = $base()->whereIn('pid', $ids)
            ->groupBy('pid')
            ->selectRaw('pid, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders,
                COUNT(DISTINCT buyer) as customers, MAX(sale_date) as last_order')
            ->get()->keyBy(fn ($r) => (string) $r->pid);

        // rank by value among all products sold in the period (one grouped query)
        $ranking = $base()->groupBy('pid')
            ->selectRaw('pid, SUM(value) as value')
            ->orderByDesc('value')
            ->pluck('value', 'pid');
        $rankOf = array_flip(array_map('strval', $ranking->keys()->all()));
        $totalSales = (float) $ranking->sum();

        $monthly = $base()->whereIn('pid', $ids)
            ->groupBy('pid', 'ym')
            ->selectRaw("pid, DATE_FORMAT(sale_date, '%Y-%m') as ym, SUM(value) as value, SUM(qty) as qty")
            ->get()->groupBy(fn ($r) => (string) $r->pid);
        $buckets = $this->eloficMonthlyBuckets($fromdate, $todate);

        // Secondary view also shows the SAP primary of the same item (Item code = product code / SAP code)
        $primary = collect();
        if ($source !== 'primary' && $this->efHasTable('sap_primary_sales')) {
            $codes = $items->flatMap(fn ($i) => [trim($i['code']), trim($i['sapCode'])])->filter()->unique()->values()->all();
            if ($codes) {
                $primary = DB::table('sap_primary_sales')
                    ->whereBetween('posting_date', [$fromdate, $todate])
                    ->when(isDistributorUser(), fn ($q) => $q->whereIn('bill_to_code', authDistributorCodes()))
                    ->whereIn('item_code', $codes)
                    ->groupBy('item_code')
                    ->selectRaw('item_code, SUM(value_after_discount) as value, SUM(quantity) as qty, COUNT(DISTINCT commercial_invoice_no) as invoices')
                    ->get()->keyBy(fn ($r) => mb_strtolower(trim($r->item_code)));
            }
        }

        $results = $items->map(function ($i) use ($stats, $rankOf, $totalSales, $monthly, $buckets, $primary, $source) {
            $st = $stats[$i['pid']] ?? null;
            $value = (float) ($st->value ?? 0);
            $qty = (float) ($st->qty ?? 0);
            $byMonth = collect($monthly[$i['pid']] ?? [])->keyBy('ym');
            $prim = null;
            if ($source !== 'primary') {
                $prim = ['value' => 0.0, 'qty' => 0.0, 'invoices' => 0];
                foreach (array_unique(array_filter([mb_strtolower(trim($i['code'])), mb_strtolower(trim($i['sapCode']))])) as $code) {
                    if ($row = $primary[$code] ?? null) {
                        $prim['value'] += (float) $row->value;
                        $prim['qty'] += (float) $row->qty;
                        $prim['invoices'] += (int) $row->invoices;
                    }
                }
            }

            return [
                'id' => $i['pid'],
                'label' => $i['label'],
                'code' => $i['code'],
                'partNo' => $i['partNo'],
                'segment' => $i['segment'],
                'is_npd' => $i['is_npd'],
                'value' => $value,
                'qty' => $qty,
                'orders' => (int) ($st->orders ?? 0),
                'customers' => (int) ($st->customers ?? 0),
                'avgRate' => $qty > 0 ? round($value / $qty, 2) : 0,
                'lastOrder' => $st && $st->last_order ? Carbon::parse($st->last_order)->format('d M Y') : null,
                'rank' => isset($rankOf[$i['pid']]) ? $rankOf[$i['pid']] + 1 : null,
                'rankOf' => count($rankOf),
                'share' => $totalSales > 0 ? round($value / $totalSales * 100, 2) : 0,
                'trend' => $buckets->map(fn ($b) => [
                    'label' => $b['label'],
                    'value' => (float) ($byMonth[substr($b['from'], 0, 7)]->value ?? 0),
                    'qty' => (float) ($byMonth[substr($b['from'], 0, 7)]->qty ?? 0),
                ])->values(),
                'primary' => $prim,
            ];
        })->values();

        return response()->json(['periodLabel' => $periodLabel, 'mode' => $source, 'results' => $results]);
    }

    /**
     * Value trend of one product for the selected dashboard filter:
     * day-wise for MTD / short custom ranges (up to 62 days), month-wise for YTD / longer ranges.
     * product_id = product id, or "sap:<item code>" for SAP items not in the product master (source=primary).
     */
    /** Product of a trend request: a products.id, or "sap:<item_code>" for SAP items not in the product master (primary only). */
    private function eloficTrendProduct(string $source, string $pid): array
    {
        if (str_starts_with($pid, 'sap:')) {
            abort_if($source !== 'primary', 404, 'Product not found');
            $code = substr($pid, 4);
            $row = DB::table('sap_primary_sales')->where('item_code', $code)->first(['item_code', 'item_description']);
            abort_if(!$row, 404, 'Product not found');
            return ['id' => $pid, 'label' => $row->item_description ?: $code, 'code' => $code];
        }
        $row = DB::table('products')->where('id', (int) $pid)->first(['id', 'product_name', 'product_code']);
        abort_if(!$row, 404, 'Product not found');
        return ['id' => (string) $row->id, 'label' => $row->product_name, 'code' => (string) $row->product_code];
    }

    /**
     * One product's sale in every state, current period vs the previous comparable period (all-states bar chart).
     * Primary: state = SAP customer_state. Secondary: state = buyer's states.id.
     * Params: source, product_id, plus the dashboard period / zone filters.
     */
    public function eloficProductStates(Request $request)
    {
        $source = $this->eloficProductSource($request);
        $product = $this->eloficTrendProduct($source, trim((string) $request->input('product_id')));
        $pid = $product['id'];

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        [$prevFrom, $prevTo, $prevLabel] = $this->eloficPreviousPeriod($request, $fromdate, $todate);
        $zoneId = $this->eloficDashboardZoneId($request);

        $byState = fn (string $f, string $t) => $this->eloficProductLines($source, $f, $t, $zoneId)
            ->where('pid', $pid)
            ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(state), ''), '')"))
            ->selectRaw("COALESCE(NULLIF(TRIM(state), ''), '') as state, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders, COUNT(DISTINCT buyer) as buyers")
            ->get()
            ->keyBy(fn ($r) => mb_strtolower((string) $r->state));
        $cur = $byState($fromdate, $todate);
        $prev = $byState($prevFrom, $prevTo);

        // secondary rows carry states.id: look the names up once
        $names = $source === 'primary' ? collect() : DB::table('states')
            ->whereIn('id', $cur->keys()->merge($prev->keys())->filter(fn ($k) => $k !== '')->map(fn ($k) => (int) $k)->unique()->values()->all())
            ->pluck('state_name', 'id');

        $universe = $this->eloficStateUniverse($source);
        $states = $cur->keys()->merge($prev->keys())->merge($universe->keys())->map(fn ($k) => (string) $k)->unique()
            ->map(function ($key) use ($cur, $prev, $names, $source, $universe) {
                $c = $cur->get($key);
                $p = $prev->get($key);
                $raw = (string) (optional($c ?? $p)->state ?? ($source === 'primary' ? $universe->get($key, '') : $key));
                $name = $source === 'primary' ? $raw : (string) ($names[(int) $raw] ?? $universe->get($raw, ''));
                return [
                    'id' => $raw !== '' && $name !== '' ? $raw : null,
                    'label' => $raw !== '' && $name !== '' ? $this->eloficStateLabel($name) : 'Unmapped',
                    'value' => (float) optional($c)->value,
                    'prev' => (float) optional($p)->value,
                    'qty' => (float) optional($c)->qty,
                    'orders' => (int) optional($c)->orders,
                    'buyers' => (int) optional($c)->buyers,
                ];
            })
            // every state stays (zero bar); "Unmapped" only when it has a sale
            ->filter(fn ($r) => $r['id'] !== null || $r['value'] > 0 || $r['prev'] > 0)
            ->sortByDesc(fn ($r) => [$r['value'], $r['prev']])
            ->values();

        return response()->json([
            'periodLabel' => $periodLabel,
            'prevLabel' => $prevLabel,
            'mode' => $source,
            'product' => $product,
            'states' => $states,
        ]);
    }

    public function eloficProductTrend(Request $request)
    {
        $source = $this->eloficProductSource($request);
        $product = $this->eloficTrendProduct($source, trim((string) $request->input('product_id')));
        $pid = $product['id'];

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;

        $format = $daily ? '%Y-%m-%d' : '%Y-%m';
        $rows = $this->eloficProductLines($source, $fromdate, $todate, $zoneId)
            ->where('pid', $pid)
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(sale_date, '{$format}') as bucket, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders")
            ->get()->keyBy('bucket');

        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $r = $rows[$d->format('Y-m-d')] ?? null;
                $points->push(['label' => $d->format('d M'), 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0)]);
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $r = $rows[substr($b['from'], 0, 7)] ?? null;
                $points->push(['label' => $b['label'], 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0)]);
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'mode' => $source,
            'granularity' => $daily ? 'day' : 'month',
            'product' => $product,
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) $points->sum('orders'),
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'activeBuckets' => $points->where('value', '>', 0)->count(),
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    /** Segment / type picker (Primary Product): SAP "Material Group 1" (segment) and "Material group desc" (type). */
    public function eloficSegmentSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $all = $request->boolean('all') && $term === ''; // dropdown opened without typing: every segment / type by sale
        if ((!$all && mb_strlen($term) < 1) || !$this->efHasTable('sap_primary_sales')) {
            return response()->json(['results' => []]);
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
        $find = fn (string $column) => $this->eloficApplyPrimaryScope(SapPrimarySale::dashboardQuery())
            ->whereNotNull($column)->where($column, '<>', '')
            ->when(!$all, fn ($q) => $q->where($column, 'like', $like))
            ->groupBy($column)
            ->selectRaw("{$column} as label, SUM(net_amount) as value")
            ->orderByDesc('value')
            ->limit($all ? 25 : 8)
            ->get();

        $results = $find('material_group_1')->map(fn ($r) => ['id' => 'segment:' . $r->label, 'label' => (string) $r->label, 'code' => 'Segment', 'segment' => 'Material Group 1'])
            ->concat($find('material_group_desc')->map(fn ($r) => ['id' => 'type:' . $r->label, 'label' => (string) $r->label, 'code' => 'Type', 'segment' => 'Material group desc']))
            ->values();

        return response()->json(['results' => $results]);
    }

    /** Primary sale trend of one segment ("segment:<Material Group 1>") or type ("type:<Material group desc>"). */
    public function eloficSegmentTrend(Request $request)
    {
        $key = (string) $request->input('key');
        abort_unless(preg_match('/^(segment|type):(.+)$/s', $key, $m), 404, 'Segment not found');
        [$kind, $value] = [$m[1], $m[2]];
        $column = $kind === 'type' ? 'ptype' : 'segment';

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';

        $base = fn () => $this->eloficProductLines('primary', $fromdate, $todate, $zoneId)->where($column, $value);
        $rows = $base()
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(sale_date, '{$format}') as bucket, SUM(value) as value, SUM(qty) as qty, COUNT(DISTINCT doc) as orders, COUNT(DISTINCT pid) as items")
            ->get()->keyBy('bucket');
        $info = $base()->selectRaw('COUNT(DISTINCT pid) as items, COUNT(DISTINCT buyer) as distributors')->first();
        $allPrimary = (float) $this->eloficProductLines('primary', $fromdate, $todate, $zoneId)->sum('value');

        $point = function (string $k, string $label) use ($rows) {
            $r = $rows[$k] ?? null;
            return ['label' => $label, 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'items' => (int) ($r->items ?? 0)];
        };
        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $points->push($point($d->format('Y-m-d'), $d->format('d M')));
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $points->push($point(substr($b['from'], 0, 7), $b['label']));
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => ['id' => $key, 'label' => $value, 'code' => $kind === 'type' ? 'Type (Material group desc)' : 'Segment (Material Group 1)'],
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) $points->sum('orders'),
                'items' => (int) ($info->items ?? 0),
                'distributors' => (int) ($info->distributors ?? 0),
                'share' => $allPrimary > 0 ? round($total / $allPrimary * 100, 2) : 0,
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    /** Distributor picker for the distributor trend (Primary Sales tab): SAP Bill to code / name the viewer may see. */
    public function eloficDistributorSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        if (!$this->efHasTable('sap_primary_sales')) {
            return response()->json(['results' => []]);
        }
        if (mb_strlen($term) < 2) {
            if (!$request->boolean('all')) {
                return response()->json(['results' => []]);
            }
            // dropdown opened without typing: top distributors of the selected period (scope + zone applied)
            [$fromdate, $todate] = $this->eloficDashboardPeriod($request);
            $zoneName = $this->eloficDashboardZoneName($this->eloficDashboardZoneId($request));
            $rows = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
                ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
                ->groupBy('dealer_code')
                ->selectRaw("dealer_code, MAX(dealer) as dealer, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state, SUM(net_amount) as value")
                ->orderByDesc('value')
                ->limit(50)
                ->get();
            return response()->json(['results' => $rows->map(fn ($r) => [
                'id' => (string) $r->dealer_code,
                'label' => $r->dealer ?: (string) $r->dealer_code,
                'code' => (string) $r->dealer_code,
                'segment' => implode(' · ', array_filter([implode(', ', array_filter([$r->city, $r->state])), 'Rs. ' . number_format((float) $r->value, 0)])),
            ])->values()]);
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        $rows = $this->eloficApplyPrimaryScope(SapPrimarySale::dashboardQuery())
            ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
            ->where(fn ($q) => $q->where('dealer_code', 'like', $like)->orWhere('dealer', 'like', $like))
            ->groupBy('dealer_code')
            ->selectRaw("dealer_code, MAX(dealer) as dealer, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state")
            ->orderByRaw('CASE WHEN dealer_code = ? THEN 0 WHEN MAX(dealer) LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%'])
            ->orderByRaw('MAX(dealer)')
            ->limit(10)
            ->get();

        return response()->json(['results' => $rows->map(fn ($r) => [
            'id' => (string) $r->dealer_code,
            'label' => $r->dealer ?: (string) $r->dealer_code,
            'code' => (string) $r->dealer_code,
            'segment' => implode(', ', array_filter([$r->city, $r->state])),
        ])->values()]);
    }

    /** Primary (SAP) sale trend of one distributor (Bill to code): day-wise up to 62 days, else month-wise. */
    public function eloficDistributorTrend(Request $request)
    {
        $code = trim((string) $request->input('dealer_code'));
        abort_if($code === '', 404, 'Distributor not found');
        abort_if(isDistributorUser() && !in_array(mb_strtolower($code), array_map('mb_strtolower', authDistributorCodes()), true), 403, 'Not allowed');
        $name = DB::table('sap_primary_sales')->where('bill_to_code', $code)->value('bill_to_name');
        abort_if($name === null && !DB::table('sap_primary_sales')->where('bill_to_code', $code)->exists(), 404, 'Distributor not found');

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneName = $this->eloficDashboardZoneName($this->eloficDashboardZoneId($request));
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';

        // scope (BM / ASM team) and zone are applied by eloficPrimarySalesBase
        $base = fn () => $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)->where('dealer_code', $code);
        $rows = $base()
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT item_code) as items")
            ->get()->keyBy('bucket');
        $info = $base()->selectRaw("COUNT(DISTINCT item_code) as items, MAX(NULLIF(city, '')) as city, MAX(NULLIF(state, '')) as state, MAX(invoice_date) as last_invoice")->first();

        $point = function (string $key, string $label) use ($rows) {
            $r = $rows[$key] ?? null;
            return ['label' => $label, 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'items' => (int) ($r->items ?? 0)];
        };
        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $points->push($point($d->format('Y-m-d'), $d->format('d M')));
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $points->push($point(substr($b['from'], 0, 7), $b['label']));
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => ['id' => $code, 'label' => $name ?: $code, 'code' => $code],
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) $points->sum('orders'),
                'items' => (int) ($info->items ?? 0),
                'place' => implode(', ', array_filter([$info->city ?? null, $info->state ?? null])),
                'lastInvoice' => !empty($info->last_invoice) ? Carbon::parse($info->last_invoice)->format('d M Y') : null,
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    /**
     * State picker for the state-wise primary trend: SAP customer_state names, with their primary sale in the selected period.
     * all=1 lists every state (highest sale first) for the dropdown.
     */
    public function eloficPrimaryStateSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $all = $request->boolean('all');
        if ((!$all && mb_strlen($term) < 2) || !$this->efHasTable('sap_primary_sales')) {
            return response()->json(['results' => []]);
        }
        [$fromdate, $todate] = $this->eloficDashboardPeriod($request);
        $zoneName = $this->eloficDashboardZoneName($this->eloficDashboardZoneId($request));

        // every state name present in SAP primary sales (names only, cached)
        $names = collect($this->eloficSapStateNames());
        if (!$all) {
            $names = $names->filter(fn ($n) => mb_stripos($n, $term) !== false)
                ->sortBy(fn ($n) => (mb_stripos($n, $term) === 0 ? '0' : '1') . mb_strtolower($n))
                ->take(10);
        }
        if ($names->isEmpty()) {
            return response()->json(['results' => []]);
        }

        $sales = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->whereIn(DB::raw('TRIM(state)'), $names->values()->all())
            ->groupBy(DB::raw('TRIM(state)'))
            ->selectRaw('TRIM(state) as state, SUM(net_amount) as value, COUNT(DISTINCT dealer_code) as distributors')
            ->get()
            ->keyBy(fn ($r) => mb_strtolower($r->state));

        return response()->json(['results' => $names->map(function ($name) use ($sales) {
            $row = $sales->get(mb_strtolower($name));
            $value = (float) optional($row)->value;
            return [
                'id' => (string) $name,
                'label' => $this->eloficStateLabel($name),
                'code' => 'State',
                'segment' => $value > 0
                    ? 'Rs. ' . number_format($value, 0) . ' · ' . (int) $row->distributors . ' distributors'
                    : 'No primary sale in this period',
                'value' => $value,
            ];
        })->sortByDesc('value')->values()]);
    }

    /** Primary (SAP) sale trend of one state (customer_state): day-wise up to 62 days, else month-wise. */
    public function eloficPrimaryStateTrend(Request $request)
    {
        $state = trim((string) $request->input('state'));
        abort_if($state === '', 404, 'State not found');

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneName = $this->eloficDashboardZoneName($this->eloficDashboardZoneId($request));
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';

        // scope (BM / ASM team) and zone are applied by eloficPrimarySalesBase
        $base = fn () => $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)->whereRaw('TRIM(state) = ?', [$state]);
        $rows = $base()
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT dealer_code) as distributors")
            ->get()->keyBy('bucket');
        $info = $base()->selectRaw('COUNT(DISTINCT dealer_code) as distributors, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT item_code) as items')->first();
        $allPrimary = (float) $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)->sum('net_amount');

        $point = function (string $key, string $label) use ($rows) {
            $r = $rows[$key] ?? null;
            return ['label' => $label, 'value' => (float) ($r->value ?? 0), 'qty' => (float) ($r->qty ?? 0), 'orders' => (int) ($r->orders ?? 0), 'distributors' => (int) ($r->distributors ?? 0)];
        };
        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $points->push($point($d->format('Y-m-d'), $d->format('d M')));
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $points->push($point(substr($b['from'], 0, 7), $b['label']));
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => ['id' => $state, 'label' => $this->eloficStateLabel($state), 'code' => 'Primary sales (SAP customer state)'],
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'share' => $allPrimary > 0 ? round($total / $allPrimary * 100, 2) : 0,
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) ($info->orders ?? 0),
                'distributors' => (int) ($info->distributors ?? 0),
                'items' => (int) ($info->items ?? 0),
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    /** Employee picker for the employee trend chart: active employees the viewer may see. */
    public function eloficEmployeeSearch(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $all = $request->boolean('all') && mb_strlen($term) < 2; // dropdown opened without typing: every employee A-Z
        if (!$all && mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
        $ids = $this->eloficEmployeeUsers(null)->pluck('id');

        $rows = DB::table('users as u')
            ->leftJoin('branches as b', 'b.id', '=', DB::raw("CAST(SUBSTRING_INDEX(u.branch_id, ',', 1) AS UNSIGNED)"))
            ->whereIn('u.id', $ids)
            ->when(!$all, fn ($query) => $query->where(function ($q) use ($like) {
                $q->where('u.name', 'like', $like)
                    ->orWhere('u.employee_codes', 'like', $like)
                    ->orWhere('u.mobile', 'like', $like);
            })->orderByRaw('CASE WHEN u.employee_codes = ? THEN 0 WHEN u.name LIKE ? THEN 1 ELSE 2 END', [$term, $term . '%']))
            ->orderBy('u.name')
            ->limit($all ? 300 : 10)
            ->get(['u.id', 'u.name', 'u.employee_codes', 'b.branch_name']);

        return response()->json(['results' => $rows->map(fn ($u) => [
            'id' => $u->id,
            'label' => $u->name ?: ('User #' . $u->id),
            'code' => trim((string) $u->employee_codes),
            'segment' => (string) ($u->branch_name ?? ''),
        ])->values()]);
    }

    /**
     * Sales trend of one employee for the dashboard filter (day-wise up to 62 days, else month-wise):
     * secondary = orders created by the employee, primary = SAP billing of the employee's customers.
     */
    public function eloficEmployeeTrend(Request $request)
    {
        $userId = (int) $request->input('user_id');
        $scope = $this->eloficScopeUserIds();
        abort_if($scope !== null && !in_array($userId, $scope, true), 403, 'Not allowed');
        $user = DB::table('users')->where('id', $userId)->first(['id', 'name', 'employee_codes']);
        abort_if(!$user, 404, 'Employee not found');

        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);
        $daily = $from->diffInDays($to) < 62;
        $format = $daily ? '%Y-%m-%d' : '%Y-%m';

        $secondary = DB::table('orders as o')
            ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
            ->whereBetween('o.order_date', [$fromdate, $todate])
            ->whereNull('o.deleted_at')
            ->where('o.created_by', $userId)
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(o.order_date, '{$format}') as bucket, SUM(od.line_total) as value, SUM(od.quantity) as qty, COUNT(DISTINCT o.id) as orders")
            ->get()->keyBy('bucket');

        // same matching rule as the employee chart: emp_code when the user has one, else sales person name
        $code = trim((string) $user->employee_codes);
        $primary = $this->eloficPrimarySalesBase($fromdate, $todate)
            ->when($code !== '', fn ($q) => $q->where('emp_code', $code), fn ($q) => $q->where('sales_person', $user->name))
            ->groupBy('bucket')
            ->selectRaw("DATE_FORMAT(invoice_date, '{$format}') as bucket, SUM(net_amount) as value, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as orders")
            ->get()->keyBy('bucket');

        $point = function (string $key, string $label) use ($secondary, $primary) {
            $s = $secondary[$key] ?? null;
            $p = $primary[$key] ?? null;
            return [
                'label' => $label,
                'secondary' => (float) ($s->value ?? 0),
                'primary' => (float) ($p->value ?? 0),
                'value' => (float) ($s->value ?? 0) + (float) ($p->value ?? 0),
                'qty' => (float) ($s->qty ?? 0) + (float) ($p->qty ?? 0),
                'orders' => (int) ($s->orders ?? 0),
                'invoices' => (int) ($p->orders ?? 0),
            ];
        };
        $points = collect();
        if ($daily) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $points->push($point($d->format('Y-m-d'), $d->format('d M')));
            }
        } else {
            foreach ($this->eloficMonthlyBuckets($fromdate, $todate) as $b) {
                $points->push($point(substr($b['from'], 0, 7), $b['label']));
            }
        }

        $total = (float) $points->sum('value');
        $peak = $points->sortByDesc('value')->first();

        return response()->json([
            'periodLabel' => $periodLabel,
            'granularity' => $daily ? 'day' : 'month',
            'item' => ['id' => $user->id, 'label' => $user->name, 'code' => $code],
            'points' => $points->values(),
            'summary' => [
                'value' => $total,
                'secondary' => (float) $points->sum('secondary'),
                'primary' => (float) $points->sum('primary'),
                'qty' => (float) $points->sum('qty'),
                'orders' => (int) $points->sum('orders'),
                'invoices' => (int) $points->sum('invoices'),
                'average' => $points->count() ? round($total / $points->count(), 2) : 0,
                'peakLabel' => $peak && $peak['value'] > 0 ? $peak['label'] : null,
                'peakValue' => $peak['value'] ?? 0,
            ],
        ]);
    }

    public function eloficPrimarySalesDashboard(Request $request)
    {
        return $this->eloficCachedJson($request, 'primary', 300, fn () => $this->eloficPrimarySalesData($request));
    }

    private function eloficPrimarySalesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $zoneName = $this->eloficDashboardZoneName($zoneId);
        $totals = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw('SUM(net_amount) as amount, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as invoices')
            ->first();
        $achievement = (float) ($totals->amount ?? 0);
        $target = $this->eloficPrimaryTargetTotal($fromdate, $todate, $zoneName);
        $totalQty = (float) ($totals->qty ?? 0);
        $totalInvoices = (int) ($totals->invoices ?? 0);

        // same period last year (same dates one year back) → growth / degrowth on the hero
        $lyFrom = Carbon::parse($fromdate)->subYearNoOverflow();
        $lyTo = Carbon::parse($todate)->subYearNoOverflow();
        $lyTotals = $this->eloficPrimarySalesBase($lyFrom->toDateString(), $lyTo->toDateString(), $zoneName)
            ->selectRaw('SUM(net_amount) as amount, SUM(quantity) as qty, COUNT(DISTINCT invoiceno) as invoices')
            ->first();
        $lastYearSales = (float) ($lyTotals->amount ?? 0);
        $lastYearLabel = $lyFrom->isSameDay($lyTo)
            ? $lyFrom->format('d M Y')
            : $lyFrom->format($lyFrom->year === $lyTo->year ? 'd M' : 'd M Y') . ' - ' . $lyTo->format('d M Y');

        $primaryMonthly = $this->eloficPrimaryMonthly($fromdate, $todate, $zoneName);
        $salesVsTarget = $this->eloficMonthlyBuckets($fromdate, $todate)->map(function ($bucket) use ($zoneName, $primaryMonthly) {
            return [
                'label' => $bucket['label'],
                'achievement' => $primaryMonthly[substr($bucket['from'], 0, 7)] ?? 0.0,
                'target' => $this->eloficPrimaryTargetTotal($bucket['from'], $bucket['to'], $zoneName),
            ];
        });

        $salesTrend = $salesVsTarget->map(fn ($item) => [
            'label' => $item['label'],
            'value' => $item['achievement'],
        ]);

        // 3 financial years x 12 months from a single grouped query (was 36 queries)
        $yoyGrowth = $this->eloficYoySeries($todate, fn ($from, $to) => $this->eloficPrimaryMonthly($from, $to, $zoneName));

        $regionWise = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("COALESCE(NULLIF(final_branch, ''), NULLIF(branch, ''), 'Unassigned') as label, SUM(net_amount) as achievement")
            ->groupBy('label')
            ->orderByDesc('achievement')
            ->limit(8)
            ->get()
            ->map(function ($row) use ($fromdate, $todate) {
                return [
                    'label' => $row->label,
                    'achievement' => (float) $row->achievement,
                    'target' => $this->eloficPrimaryTargetTotal($fromdate, $todate, $row->label),
                ];
            });

        // top distributor of the period = default of the distributor trend chart
        $top = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->whereNotNull('dealer_code')->where('dealer_code', '<>', '')
            ->groupBy('dealer_code')
            ->selectRaw('dealer_code, MAX(dealer) as dealer, SUM(net_amount) as value')
            ->orderByDesc('value')
            ->first();
        $topDistributor = $top ? ['id' => (string) $top->dealer_code, 'label' => $top->dealer ?: (string) $top->dealer_code, 'code' => (string) $top->dealer_code] : null;

        // all states by primary sale (SAP customer_state); blank state goes to "Unmapped"
        // previous comparable period for the trend line (same dates last month / last FY / preceding range)
        [$prevFrom, $prevTo, $prevLabel] = $this->eloficPreviousPeriod($request, $fromdate, $todate);
        $primaryStates = fn (string $f, string $t) => $this->eloficPrimarySalesBase($f, $t, $zoneName)
            ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(state), ''), '')"))
            ->selectRaw("COALESCE(NULLIF(TRIM(state), ''), '') as state, SUM(net_amount) as value, COUNT(DISTINCT invoiceno) as orders, COUNT(DISTINCT dealer_code) as distributors")
            ->get()
            ->keyBy(fn ($r) => mb_strtolower((string) $r->state));
        $curStates = $primaryStates($fromdate, $todate);
        $prevStates = $primaryStates($prevFrom, $prevTo);
        $universe = $this->eloficStateUniverse('primary');
        $primaryStateWise = $curStates->keys()->merge($prevStates->keys())->merge($universe->keys())->map(fn ($k) => (string) $k)->unique()
            ->map(function ($key) use ($curStates, $prevStates, $universe) {
                $cur = $curStates->get($key);
                $prev = $prevStates->get($key);
                $name = (string) (optional($cur ?? $prev)->state ?? $universe->get($key, ''));
                return [
                    'id' => $name !== '' ? $name : null,
                    'label' => $name !== '' ? $this->eloficStateLabel($name) : 'Unmapped',
                    'value' => (float) optional($cur)->value,
                    'prev' => (float) optional($prev)->value,
                    'orders' => (int) optional($cur)->orders,
                    'distributors' => (int) optional($cur)->distributors,
                ];
            })
            // every state stays (zero bar); "Unmapped" only when it has a sale
            ->filter(fn ($r) => $r['id'] !== null || $r['value'] > 0 || $r['prev'] > 0)
            ->sortByDesc(fn ($r) => [$r['value'], $r['prev']])
            ->values();

        // top state of the period = default of the state-wise primary trend chart
        $topStateRow = $primaryStateWise->first(fn ($r) => $r['id'] !== null && $r['value'] > 0);
        $topState = $topStateRow ? ['id' => $topStateRow['id'], 'label' => $topStateRow['label'], 'code' => 'State'] : null;

        $topDealers = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("COALESCE(NULLIF(dealer, ''), 'Unassigned') as label, COALESCE(MAX(NULLIF(state, '')), '-') as state, COALESCE(MAX(NULLIF(city, '')), '') as city, SUM(net_amount) as value, COUNT(DISTINCT invoiceno) as orders")
            ->groupBy('label')
            ->orderByDesc('value')
            ->limit(10)
            ->get();

        return [
            'periodLabel' => $periodLabel,
            'source' => 'sap_primary_sales.value_after_discount',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'topDistributor' => $topDistributor,
            'topState' => $topState,
            'kpis' => [
                'primarySalesAchievement' => $achievement,
                'primarySalesTarget' => $target,
                'overallAchievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
                'totalQuantity' => $totalQty,
                'totalInvoices' => $totalInvoices,
                'lastYearSales' => $lastYearSales,
                'lastYearQty' => (float) ($lyTotals->qty ?? 0),
                'lastYearInvoices' => (int) ($lyTotals->invoices ?? 0),
                'lastYearLabel' => $lastYearLabel,
                'growthPercent' => $lastYearSales > 0 ? round(($achievement - $lastYearSales) / $lastYearSales * 100, 1) : null,
            ],
            'charts' => [
                'stateWiseSales' => $primaryStateWise,
                'stateWisePrevLabel' => $prevLabel,
                'topDealers' => $topDealers,
                'salesVsTarget' => $salesVsTarget,
                'salesTrend' => $salesTrend,
                'yoyGrowth' => $yoyGrowth,
                'regionWiseSales' => $regionWise,
            ],
        ];
    }

    public function eloficEmployeesDashboard(Request $request)
    {
        return $this->eloficCachedJson($request, 'employees', 120, fn () => $this->eloficEmployeesData($request));
    }

    private function eloficEmployeesData(Request $request): array
    {
        [$fromdate, $todate, $periodLabel] = $this->eloficDashboardPeriod($request);
        $zoneId = $this->eloficDashboardZoneId($request);
        $zoneName = $this->eloficDashboardZoneName($zoneId);
        $today = Carbon::today()->toDateString();
        $users = $this->eloficEmployeeUsers($zoneId);
        $userIds = $users->pluck('id');

        $todayAttendance = DB::table('attendances')
            ->whereDate('punchin_date', $today)
            ->whereIn('user_id', $userIds);
        $todayOnMarket = (int) (clone $todayAttendance)
            ->whereNotNull('punchin_time')
            ->where(function ($query) {
                $query->whereNull('working_type')
                    ->orWhere('working_type', 'not like', '%leave%');
            })
            ->distinct('user_id')
            ->count('user_id');
        $leaveQuery = (clone $todayAttendance)
            ->whereNotNull('punchin_time')
            ->where('working_type', 'like', '%leave%');
        $todayOnLeave = (int) $leaveQuery->distinct('user_id')->count('user_id');

        $punchedInUserIds = (clone $todayAttendance)
            ->whereNotNull('punchin_time')
            ->distinct()
            ->pluck('user_id');
        $misPunch = $userIds->diff($punchedInUserIds)->count();

        $secondaryOrders = DB::table('orders as o')
            ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
            ->whereBetween('o.order_date', [$fromdate, $todate])
            ->whereNull('o.deleted_at')
            ->whereIn('o.created_by', $userIds);

        $orderTotals = (clone $secondaryOrders)
            ->selectRaw('SUM(od.quantity) as qty, SUM(od.line_total) as amount, COUNT(DISTINCT o.buyer_id) as customers')
            ->first();
        $totalOrderQty = (float) ($orderTotals->qty ?? 0);
        $totalOrderValue = (float) ($orderTotals->amount ?? 0);
        $uniqueActiveCustomers = (int) ($orderTotals->customers ?? 0);

        $primaryTotals = $this->eloficPrimarySalesBase($fromdate, $todate, $zoneName)
            ->selectRaw("SUM(net_amount) as amount, SUM(quantity) as qty, COUNT(DISTINCT NULLIF(dealer_code, '')) as customers")
            ->first();
        $primaryValue = (float) ($primaryTotals->amount ?? 0);

        // Per-employee figures in a handful of grouped queries instead of 4-8 queries per employee
        $secondaryByUser = (clone $secondaryOrders)
            ->groupBy('o.created_by')
            ->selectRaw('o.created_by as uid, SUM(od.line_total) as total')
            ->pluck('total', 'uid');
        $primaryByUser = $this->eloficPrimaryAchievementByUser($fromdate, $todate, $users);

        // Target vs achievement, kept apart by type:
        //  secondary = order value (orders) vs secondary targets
        //  primary   = SAP invoice value vs primary targets – only employees who have a primary target
        $employeeRows = function ($achievementByUser, array $targetsByUser) use ($users) {
            return $users->map(function ($user) use ($achievementByUser, $targetsByUser) {
                $achievement = (float) ($achievementByUser[$user->id] ?? 0);
                $target = (float) ($targetsByUser[$user->id] ?? 0);
                $employeeCode = trim((string) ($user->name ?? ''));
                return [
                    'label' => $employeeCode !== '' ? $employeeCode : ('User #' . $user->id),
                    'name' => $user->name ?: ('User #' . $user->id),
                    'code' => trim((string) ($user->employee_codes ?? '')),
                    'achievement' => $achievement,
                    'target' => $target,
                    'achievementPercent' => $target > 0 ? round(($achievement / $target) * 100, 2) : 0,
                ];
            });
        };
        $secondaryTargetsByUser = $this->eloficEmployeeTargetsByUser($fromdate, $todate, $userIds->all(), 'secondary');
        $primaryTargetsByUser = $this->eloficEmployeeTargetsByUser($fromdate, $todate, $userIds->all(), 'primary');
        $employeeTargets = $employeeRows($secondaryByUser, $secondaryTargetsByUser)
            ->filter(fn ($row) => $row['achievement'] > 0 || $row['target'] > 0)
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->take(60);
        $employeePrimaryTargets = $employeeRows($primaryByUser, $primaryTargetsByUser)
            ->filter(fn ($row) => $row['target'] > 0)
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $visits = $this->eloficVisitStats($fromdate, $todate, $userIds);

        return [
            'periodLabel' => $periodLabel,
            'source' => 'users + attendances + orders/order_details + sap_primary_sales + check_in',
            'filter' => compact('fromdate', 'todate', 'zoneId'),
            'kpis' => [
                'totalEmployees' => $users->count(),
                'todayOnMarket' => $todayOnMarket,
                'todayOnLeave' => $todayOnLeave,
                'misPunch' => $misPunch,
            ],
            'summary' => [
                'totalOrderQty' => $totalOrderQty,
                'totalOrderValue' => $totalOrderValue + $primaryValue,
                // hero split: each type against its own team target
                'secondaryValue' => $totalOrderValue,
                'secondaryTarget' => (float) array_sum($secondaryTargetsByUser),
                'primaryValue' => $primaryValue,
                // Team order summary split: secondary = orders, primary = SAP invoices (customers = distributors billed)
                'secondaryQty' => $totalOrderQty,
                'primaryQty' => (float) ($primaryTotals->qty ?? 0),
                'secondaryCustomers' => $uniqueActiveCustomers,
                'primaryCustomers' => (int) ($primaryTotals->customers ?? 0),
                'primaryTarget' => (float) array_sum($primaryTargetsByUser),
                'uniqueActiveCustomers' => $uniqueActiveCustomers,
            ],
            'charts' => [
                'employeeTargetVsAchievement' => $employeeTargets,
                'employeeTargetVsAchievementPrimary' => $employeePrimaryTargets,
                'visits' => $visits,
            ],
        ];
    }

    /**
     * Active Sales & Marketing employee users. Same rule as User Management: users holding a customer role
     * (distributors created as users) are not employees.
     */
    private function eloficEmployeeUsers(?int $zoneId)
    {
        $customerRoleIds = (array) config('constants.customer_roles', []);
        return DB::table('users')
            ->where('active', 'Y')
            ->when(!empty($customerRoleIds), fn ($query) => $query->whereNotIn('id', function ($sub) use ($customerRoleIds) {
                $sub->select('model_id')
                    ->from(config('permission.table_names.model_has_roles', 'model_has_roles'))
                    ->where('model_type', (new \App\Models\User)->getMorphClass())
                    ->whereIn('role_id', $customerRoleIds);
            }))
            // Employees dashboard covers only the Sales and Marketing department
            ->whereIn('department_id', function ($sub) {
                $sub->select('id')
                    ->from('departments')
                    ->whereRaw('LOWER(name) LIKE ?', ['%sales%'])
                    ->whereRaw('LOWER(name) LIKE ?', ['%marketing%']);
            })
            ->when($zoneId, fn ($query) => $query->where('branch_id', $zoneId))
            ->when($this->eloficScopeUserIds() !== null, fn ($query) => $query->whereIn('id', $this->eloficScopeUserIds()))
            ->select('id', 'name', 'employee_codes')
            ->get();
    }

    /**
     * Employee-wise visits for its own date range (a single day works too).
     * Params: fromDate, toDate (Y-m-d, default today), zoneId.
     * Per employee and customer type: visits, unique customers, new customers registered in range by that employee.
     */
    public function eloficEmployeeVisits(Request $request)
    {
        return $this->eloficCachedJson($request, 'employee-visits', 120, fn () => $this->eloficEmployeeVisitsData($request));
    }

    private function eloficEmployeeVisitsData(Request $request): array
    {
        $today = Carbon::today()->toDateString();
        try {
            $from = Carbon::parse($request->input('fromDate') ?: $today);
            $to = Carbon::parse($request->input('toDate') ?: $from->toDateString());
        } catch (\Throwable $e) {
            $from = $to = Carbon::today();
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $fromdate = $from->toDateString();
        $todate = $to->toDateString();
        $types = ['RETAILER', 'MECHANIC', 'GARAGE', 'WORKSHOP'];
        $label = $fromdate === $todate ? $from->format('d M Y') : $from->format('d M Y') . ' - ' . $to->format('d M Y');

        $users = $this->eloficEmployeeUsers($this->eloficDashboardZoneId($request));
        $zero = fn () => ['visits' => 0, 'unique' => 0, 'existing' => 0, 'new' => 0];
        $rows = [];
        foreach ($users as $user) {
            $rows[$user->id] = [
                'id' => $user->id,
                'name' => trim((string) $user->name) !== '' ? $user->name : ('User #' . $user->id),
                'code' => trim((string) ($user->employee_codes ?? '')),
                'ALL' => $zero(),
                'repeats' => [],
            ];
            foreach (array_merge($types, ['OTHER']) as $t) {
                $rows[$user->id][$t] = $zero();
            }
        }

        $typeExpr = "CASE WHEN UPPER(sc.type) IN ('" . implode("','", $types) . "') THEN UPPER(sc.type) ELSE 'OTHER' END";
        // a visited customer is "new" when that same employee registered it in range, otherwise "existing"
        $newExpr = 'sc.created_at BETWEEN ? AND ?' . ($this->efHasColumn('secondary_customers', 'created_by') ? ' AND sc.created_by = ci.user_id' : '');
        $newBindings = [$fromdate . ' 00:00:00', $todate . ' 23:59:59'];
        if ($this->efHasTable('check_in') && !empty($rows)) {
            $stats = DB::table('check_in as ci')
                ->join('secondary_customers as sc', 'sc.id', '=', 'ci.entity_id')
                ->where('ci.entity_type', 'secondary_customer')
                ->whereBetween('ci.checkin_date', [$fromdate, $todate])
                ->whereIn('ci.user_id', array_keys($rows))
                ->selectRaw("ci.user_id, {$typeExpr} as ctype, COUNT(*) as visits, COUNT(DISTINCT ci.entity_id) as uniq, COUNT(DISTINCT CASE WHEN {$newExpr} THEN NULL ELSE ci.entity_id END) as existing", $newBindings)
                ->groupBy('ci.user_id', 'ctype')
                ->get();
            foreach ($stats as $r) {
                if (!isset($rows[$r->user_id])) {
                    continue;
                }
                $vals = ['visits' => (int) $r->visits, 'unique' => (int) $r->uniq, 'existing' => (int) $r->existing];
                // customer types are disjoint, so distinct counts can be summed for ALL
                foreach ($vals as $k => $v) {
                    $rows[$r->user_id][$r->ctype][$k] = $v;
                    $rows[$r->user_id]['ALL'][$k] += $v;
                }
            }
        }

        // Customers visited more than once in range (explains visits > unique): name, type, existing or new
        if ($this->efHasTable('check_in') && !empty($rows)) {
            $repeats = DB::table('check_in as ci')
                ->join('secondary_customers as sc', 'sc.id', '=', 'ci.entity_id')
                ->where('ci.entity_type', 'secondary_customer')
                ->whereBetween('ci.checkin_date', [$fromdate, $todate])
                ->whereIn('ci.user_id', array_keys($rows))
                ->selectRaw("ci.user_id, ci.entity_id, MAX(sc.shop_name) as shop_name, MAX(sc.owner_name) as owner_name, MAX({$typeExpr}) as ctype, COUNT(*) as visits, MAX(CASE WHEN {$newExpr} THEN 1 ELSE 0 END) as is_new", $newBindings)
                ->groupBy('ci.user_id', 'ci.entity_id')
                ->havingRaw('COUNT(*) > 1')
                ->orderByDesc('visits')
                ->get();
            foreach ($repeats as $r) {
                if (!isset($rows[$r->user_id])) {
                    continue;
                }
                $rows[$r->user_id]['repeats'][] = [
                    'name' => trim((string) ($r->shop_name ?: $r->owner_name)) ?: ('Customer #' . $r->entity_id),
                    'type' => $r->ctype,
                    'visits' => (int) $r->visits,
                    'isNew' => (bool) $r->is_new,
                ];
            }
        }

        // New customers registered in range, credited to the employee who created them
        if (!empty($rows) && $this->efHasColumn('secondary_customers', 'created_by')) {
            $registered = $this->eloficRegisteredCustomers($fromdate, $todate, array_keys($rows))
                ->selectRaw("sc.created_by as user_id, {$typeExpr} as ctype, COUNT(*) as new_cust")
                ->groupBy('sc.created_by', 'ctype')
                ->get();
            foreach ($registered as $r) {
                if (!isset($rows[$r->user_id])) {
                    continue;
                }
                $rows[$r->user_id][$r->ctype]['new'] += (int) $r->new_cust;
                $rows[$r->user_id]['ALL']['new'] += (int) $r->new_cust;
            }
        }

        $rows = collect($rows)->sortByDesc(fn ($r) => $r['ALL']['visits'])->values();

        return [
            'periodLabel' => $label,
            'filter' => compact('fromdate', 'todate'),
            'types' => $types,
            'employees' => $rows,
        ];
    }

    /** Secondary customers registered between the dates, by the given employees when created_by is tracked. */
    private function eloficRegisteredCustomers(string $fromdate, string $todate, $userIds)
    {
        return DB::table('secondary_customers as sc')
            ->whereBetween('sc.created_at', [$fromdate . ' 00:00:00', $todate . ' 23:59:59'])
            ->when($this->efHasColumn('secondary_customers', 'deleted_at'), fn ($q) => $q->whereNull('sc.deleted_at'))
            ->when($this->efHasColumn('secondary_customers', 'created_by'), fn ($q) => $q->whereIn('sc.created_by', collect($userIds)->all()));
    }

    /**
     * Secondary-customer visits (check_in) by employees, split by customer type.
     * - visits:    every check-in
     * - unique:    distinct customers visited
     * - new:       customers registered (secondary_customers.created_at) in this period by these employees,
     *              bucketed by registration date, whether visited or not
     * Daily buckets for periods up to 62 days, monthly beyond that.
     */
    private function eloficVisitStats(string $fromdate, string $todate, $userIds): array
    {
        $types = ['RETAILER', 'MECHANIC', 'GARAGE', 'WORKSHOP'];
        $daily = Carbon::parse($fromdate)->diffInDays(Carbon::parse($todate)) <= 62;

        $buckets = [];
        if ($daily) {
            for ($d = Carbon::parse($fromdate); $d->lte(Carbon::parse($todate)); $d->addDay()) {
                $buckets[$d->format('Y-m-d')] = $d->format('d M');
            }
        } else {
            for ($d = Carbon::parse($fromdate)->startOfMonth(); $d->lte(Carbon::parse($todate)); $d->addMonth()) {
                $buckets[$d->format('Y-m')] = $d->format('M y');
            }
        }

        $empty = ['granularity' => $daily ? 'day' : 'month', 'types' => $types, 'buckets' => [], 'totals' => []];
        if (!$this->efHasTable('check_in') || collect($userIds)->isEmpty()) {
            return $empty;
        }

        $base = DB::table('check_in as ci')
            ->join('secondary_customers as sc', 'sc.id', '=', 'ci.entity_id')
            ->where('ci.entity_type', 'secondary_customer')
            ->whereBetween('ci.checkin_date', [$fromdate, $todate])
            ->whereIn('ci.user_id', collect($userIds)->all());

        $typeExpr = "CASE WHEN UPPER(sc.type) IN ('" . implode("','", $types) . "') THEN UPPER(sc.type) ELSE 'OTHER' END";
        $metrics = "COUNT(*) as visits, COUNT(DISTINCT ci.entity_id) as uniq";
        $bucketExpr = $daily ? "DATE_FORMAT(ci.checkin_date, '%Y-%m-%d')" : "DATE_FORMAT(ci.checkin_date, '%Y-%m')";

        $byBucket = (clone $base)
            ->selectRaw("{$bucketExpr} as bucket, {$typeExpr} as ctype, {$metrics}")
            ->groupBy('bucket', 'ctype')
            ->get();
        $byType = (clone $base)
            ->selectRaw("{$typeExpr} as ctype, {$metrics}")
            ->groupBy('ctype')
            ->get()
            ->keyBy('ctype');

        // New customers registered in the period by these employees (by registration date)
        $regBucketExpr = $daily ? "DATE_FORMAT(sc.created_at, '%Y-%m-%d')" : "DATE_FORMAT(sc.created_at, '%Y-%m')";
        $registered = $this->eloficRegisteredCustomers($fromdate, $todate, $userIds)
            ->selectRaw("{$regBucketExpr} as bucket, {$typeExpr} as ctype, COUNT(*) as new_cust")
            ->groupBy('bucket', 'ctype')
            ->get();

        $zero = fn () => ['visits' => 0, 'unique' => 0, 'new' => 0];
        $rows = [];
        foreach ($buckets as $key => $label) {
            $rows[$key] = ['label' => $label, 'ALL' => $zero()];
            foreach (array_merge($types, ['OTHER']) as $t) {
                $rows[$key][$t] = $zero();
            }
        }
        foreach ($byBucket as $r) {
            if (!isset($rows[$r->bucket])) {
                continue;
            }
            $vals = ['visits' => (int) $r->visits, 'unique' => (int) $r->uniq];
            // customer types are disjoint, so distinct counts can be summed for ALL
            foreach ($vals as $k => $v) {
                $rows[$r->bucket][$r->ctype][$k] = $v;
                $rows[$r->bucket]['ALL'][$k] += $v;
            }
        }

        $totals = ['ALL' => $zero()];
        foreach (array_merge($types, ['OTHER']) as $t) {
            $row = $byType->get($t);
            $totals[$t] = $row ? ['visits' => (int) $row->visits, 'unique' => (int) $row->uniq, 'new' => 0] : $zero();
            foreach ($totals[$t] as $k => $v) {
                $totals['ALL'][$k] += $v;
            }
        }

        foreach ($registered as $r) {
            $n = (int) $r->new_cust;
            if (isset($rows[$r->bucket])) {
                $rows[$r->bucket][$r->ctype]['new'] += $n;
                $rows[$r->bucket]['ALL']['new'] += $n;
            }
            $totals[$r->ctype]['new'] += $n;
            $totals['ALL']['new'] += $n;
        }

        return [
            'granularity' => $daily ? 'day' : 'month',
            'types' => $types,
            'buckets' => array_values($rows),
            'totals' => $totals,
        ];
    }

    private function eloficDashboardPeriod(Request $request): array
    {
        $type = strtoupper($request->input('filterType', 'MTD'));
        $today = Carbon::today();

        if ($type === 'YTD') {
            $currentFy = $today->month >= 4 ? $today->year : $today->year - 1;
            // fy = start year of the chosen financial year (2025 = FY 25-26); default / invalid = current FY
            $fyStartYear = (int) $request->input('fy', $currentFy);
            if ($fyStartYear < 2000 || $fyStartYear > $currentFy) {
                $fyStartYear = $currentFy;
            }
            $fyName = 'FY ' . substr((string) $fyStartYear, -2) . '-' . substr((string) ($fyStartYear + 1), -2);
            $from = Carbon::create($fyStartYear, 4, 1);
            if ($fyStartYear < $currentFy) {
                // a past financial year: the whole year, Apr - Mar
                $to = Carbon::create($fyStartYear + 1, 3, 31);
                return [$from->toDateString(), $to->toDateString(), $fyName . ' (Apr ' . $fyStartYear . ' - Mar ' . ($fyStartYear + 1) . ')'];
            }
            $to = $today;
            return [$from->toDateString(), $to->toDateString(), $fyName . ' YTD (Apr ' . $fyStartYear . ' - ' . $to->format('M Y') . ')'];
        }

        if ($type === 'CUSTOM' && $request->filled('fromDate') && $request->filled('toDate')) {
            $from = Carbon::parse($request->input('fromDate'));
            $to = Carbon::parse($request->input('toDate'));
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
            return [$from->toDateString(), $to->toDateString(), $from->format('d M Y') . ' - ' . $to->format('d M Y')];
        }

        return [$today->copy()->startOfMonth()->toDateString(), $today->toDateString(), 'MTD ' . $today->format('M Y')];
    }

    /**
     * Comparable period before [from, to] for growth lines:
     * MTD -> same dates last month, YTD -> same dates last FY, custom -> same-length range just before
     * (whole calendar months shift by whole months).
     */
    private function eloficPreviousPeriod(Request $request, string $fromdate, string $todate): array
    {
        $type = strtoupper($request->input('filterType', 'MTD'));
        $from = Carbon::parse($fromdate);
        $to = Carbon::parse($todate);

        if ($type === 'YTD') {
            [$pFrom, $pTo] = [$from->copy()->subYearNoOverflow(), $to->copy()->subYearNoOverflow()];
        } elseif ($type !== 'CUSTOM' || ($from->day === 1 && $to->isSameDay($to->copy()->endOfMonth()))) {
            $months = $type !== 'CUSTOM' ? 1 : max(1, (int) round(abs($from->diffInMonths($to->copy()->addDay()))));
            $pFrom = $from->copy()->subMonthsNoOverflow($months);
            $pTo = $type !== 'CUSTOM' ? $to->copy()->subMonthsNoOverflow($months) : $from->copy()->subDay();
        } else {
            $days = $from->diffInDays($to) + 1;
            $pTo = $from->copy()->subDay();
            $pFrom = $pTo->copy()->subDays($days - 1);
        }

        $label = $pFrom->isSameDay($pTo)
            ? $pFrom->format('d M Y')
            : $pFrom->format($pFrom->year === $pTo->year ? 'd M' : 'd M Y') . ' - ' . $pTo->format('d M Y');

        return [$pFrom->toDateString(), $pTo->toDateString(), $label];
    }

    private function eloficDashboardZoneId(Request $request): ?int
    {
        $zoneId = $request->input('zoneId');
        return is_numeric($zoneId) && (int) $zoneId > 0 ? (int) $zoneId : null;
    }

    /**
     * Roles that see the whole company on the dashboard. Everyone else (BM, ZM, ASM, ...)
     * only sees the employees reporting to them (getUsersReportingToAuth). Same list as
     * getUsersReportingToAuth's "all users" branch, minus the branch-based roles.
     */
    private const EF_FULL_ACCESS_ROLES = [
        'superadmin', 'Admin', 'subAdmin', 'CRM', 'HR_Admin', 'HO_Account', 'Sub_Support',
        'Service Admin', 'All Customers', 'Sub billing', 'Sales Admin', 'Marketing_Admin',
        'MIS_ADMIN', 'Data_Crm',
    ];

    private bool $efScopeResolved = false;
    private ?array $efScopeIds = null;
    private ?array $efScopeUsers = null;

    /** null = no restriction; otherwise the user ids (self + reporting hierarchy) the viewer may see. */
    private function eloficScopeUserIds(): ?array
    {
        if (!$this->efScopeResolved) {
            $this->efScopeResolved = true;
            $user = Auth::user();
            if ($user && ((int) $user->id === 41012 || !$user->hasAnyRole(self::EF_FULL_ACCESS_ROLES))) {
                $this->efScopeIds = array_values(array_unique(array_map('intval', getUsersReportingToAuth($user->id))));
                if (empty($this->efScopeIds)) {
                    $this->efScopeIds = [(int) $user->id];
                }
            }
        }

        return $this->efScopeIds;
    }

    /** id, name, employee_codes, branch_id of the scoped users (only when scoped). */
    private function eloficScopeUsers()
    {
        $ids = $this->eloficScopeUserIds();
        if ($ids === null) {
            return null;
        }
        if ($this->efScopeUsers === null) {
            $this->efScopeUsers = DB::table('users')->whereIn('id', $ids)
                ->get(['id', 'name', 'employee_codes', 'branch_id'])->all();
        }

        return collect($this->efScopeUsers);
    }

    /** Branches the scoped users belong to (branch_id may be a comma list). */
    private function eloficScopeBranchIds(): ?array
    {
        $users = $this->eloficScopeUsers();
        if ($users === null) {
            return null;
        }

        return $users->flatMap(fn ($user) => explode(',', (string) $user->branch_id))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Restricts a primary_sales query to rows of the scoped users (emp_code, else sales_person name). */
    private function eloficApplyPrimaryScope($query, string $prefix = '')
    {
        // Distributor login: only the SAP lines billed to its own code (dealer_code = bill_to_code).
        if (isDistributorUser()) {
            return $query->whereIn($prefix . 'dealer_code', authDistributorCodes());
        }

        $users = $this->eloficScopeUsers();
        if ($users === null) {
            return $query;
        }
        $codes = $users->pluck('employee_codes')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $names = $users->pluck('name')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $hasCode = true; // always present in eloficPrimarySource()
        $hasPerson = true;

        $query->where(function ($sub) use ($codes, $names, $hasCode, $hasPerson, $prefix) {
            $sub->whereRaw('1 = 0');
            if ($hasCode && !empty($codes)) {
                $sub->orWhereIn($prefix . 'emp_code', $codes);
            }
            if ($hasPerson && !empty($names)) {
                $sub->orWhereIn($prefix . 'sales_person', $names);
            }
        });

        return $query;
    }

    private function eloficDashboardZoneName(?int $zoneId): ?string
    {
        if (!$zoneId) {
            return null;
        }

        return DB::table('branches')
            ->where('id', $zoneId)
            ->value('branch_name');
    }

    private function eloficOrderDetailsBase(string $fromdate, string $todate, ?int $zoneId = null)
    {
        $query = DB::table('order_details as od')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->whereBetween('o.order_date', [$fromdate, $todate])
            ->whereNull('o.deleted_at');

        if ($zoneId) {
            $query->join('users as zu', 'zu.id', '=', 'o.created_by')
                ->where('zu.branch_id', $zoneId);
        }
        if (($distributorId = $this->efDistributorId()) !== null) {
            $query->where('o.seller_id', $distributorId)
                ->where(fn ($t) => $t->whereNull('o.seller_type')->orWhere('o.seller_type', '!=', 'RETAILER'));
        } elseif (($scopeIds = $this->eloficScopeUserIds()) !== null) {
            $query->whereIn('o.created_by', $scopeIds);
        }

        return $query;
    }

    /** master_distributors.id of a Distributor login (orders.seller_id, secondary_customers.distributor_name), else null. */
    private function efDistributorId(): ?int
    {
        return isDistributorUser() ? (int) Auth::user()->customerid : null;
    }

    /**
     * Target of a Distributor login from the dealer / distributor targets (lakh per month, by
     * distributor code), pro-rated for months the period covers only partly. Returns rupees.
     */
    private function eloficDistributorTargetTotal(string $fromdate, string $todate, string $type): float
    {
        $from = Carbon::parse($fromdate)->startOfDay();
        $to = Carbon::parse($todate)->startOfDay();
        $rows = DB::table('salestargetcustomers')
            ->whereIn('customer_code', authDistributorCodes())
            ->whereRaw('LOWER(type) = ?', [$type])
            ->get(['month', 'year', 'target']);

        $total = 0.0;
        foreach ($rows as $row) {
            try {
                $start = Carbon::parse('1 ' . $row->month . ' ' . $row->year)->startOfDay();
            } catch (\Throwable $e) {
                continue;
            }
            $end = $start->copy()->endOfMonth()->startOfDay();
            $overlapFrom = $start->gt($from) ? $start : $from;
            $overlapTo = $end->lt($to) ? $end : $to;
            if ($overlapFrom->gt($overlapTo)) {
                continue;
            }
            $total += (float) $row->target * (($overlapFrom->diffInDays($overlapTo) + 1) / $start->daysInMonth);
        }

        return $this->eloficTargetLakhToRupees($total);
    }

    private function eloficPrimarySalesBase(string $fromdate, string $todate, ?string $branchName = null)
    {
        // date range is applied inside the source as well, on the indexed posting_date (see dashboardQuery)
        $query = SapPrimarySale::dashboardQuery($fromdate, $todate)
            ->whereBetween('invoice_date', [$fromdate, $todate]);

        if ($branchName) {
            $query->where(function ($subQuery) use ($branchName) {
                $subQuery->where('final_branch', $branchName)
                    ->orWhere('branch', $branchName);
            });
        }

        return $this->eloficApplyPrimaryScope($query);
    }

    private function eloficTargetLakhToRupees(float $target): float
    {
        return $target * 100000;
    }

    private function eloficTargetBase(string $fromdate, string $todate, ?int $zoneId = null)
    {
        $query = DB::table('sales_targets')
            ->whereDate('sales_targets.startdate', '<=', $todate)
            ->where(function ($dateQuery) use ($fromdate) {
                $dateQuery->whereNull('sales_targets.enddate')
                    ->orWhereDate('sales_targets.enddate', '>=', $fromdate);
            });

        if ($zoneId) {
            $query->join('users as tu', 'tu.id', '=', 'sales_targets.userid')
                ->where('tu.branch_id', $zoneId);
        }
        if (($scopeIds = $this->eloficScopeUserIds()) !== null) {
            $query->whereIn('sales_targets.userid', $scopeIds);
        }

        return $query;
    }

    private function eloficTargetTotal(string $fromdate, string $todate, ?int $zoneId = null): float
    {
        if (isDistributorUser()) {
            return $this->eloficDistributorTargetTotal($fromdate, $todate, 'secondary');
        }
        $target = $this->eloficTargetLakhToRupees((float) $this->eloficTargetBase($fromdate, $todate, $zoneId)->sum('amount'));
        if ($target <= 0 && $this->efHasTable('salestargetusers')) {
            $target = (float) $this->eloficLegacyTargetTotal($fromdate, $todate, $zoneId);
        }
        if ($target <= 0 && $this->efHasTable('branchwise_targets')) {
            $target = (float) $this->eloficBranchwiseTargetTotal($fromdate, $todate, $zoneId, 'secondary');
        }
        return $target;
    }

    private function eloficLegacyTargetTotal(string $fromdate, string $todate, ?int $zoneId = null): float
    {
        $query = DB::table('salestargetusers');
        if ($this->efHasColumn('salestargetusers', 'type')) {
            $query->where(function ($typeQuery) {
                $typeQuery->where('type', 'secondary')
                    ->orWhereNull('type')
                    ->orWhere('type', '');
            });
        }
        if ($zoneId) {
            if ($this->efHasColumn('salestargetusers', 'branch_id')) {
                $query->where('branch_id', $zoneId);
            } elseif ($this->efHasColumn('salestargetusers', 'userid')) {
                $query->join('users as tu', 'tu.id', '=', 'salestargetusers.userid')
                    ->where('tu.branch_id', $zoneId);
            } elseif ($this->efHasColumn('salestargetusers', 'user_id')) {
                $query->join('users as tu', 'tu.id', '=', 'salestargetusers.user_id')
                    ->where('tu.branch_id', $zoneId);
            }
        }
        $this->eloficWhereTargetPeriod($query, 'salestargetusers', $fromdate, $todate);
        if (!$this->eloficApplyTargetUserScope($query, 'salestargetusers')) {
            return 0.0;
        }
        return $this->eloficTargetLakhToRupees((float) $query->sum('target'));
    }

    private function eloficBranchwiseTargetTotal(string $fromdate, string $todate, ?int $zoneId = null, ?string $type = null): float
    {
        $query = DB::table('branchwise_targets');
        if ($type && $this->efHasColumn('branchwise_targets', 'type')) {
            $query->where(function ($typeQuery) use ($type) {
                $typeQuery->where('type', $type)
                    ->orWhereNull('type')
                    ->orWhere('type', '');
            });
        }
        if ($zoneId && $this->efHasColumn('branchwise_targets', 'branch_id')) {
            $query->where('branch_id', $zoneId);
        }
        if (!$this->eloficApplyTargetUserScope($query, 'branchwise_targets')) {
            return 0.0;
        }
        $this->eloficWhereTargetPeriod($query, 'branchwise_targets', $fromdate, $todate);

        $target = $this->efHasColumn('branchwise_targets', 'target') ? (float) (clone $query)->sum('target') : 0;
        if ($target <= 0 && $this->efHasColumn('branchwise_targets', 'amount')) {
            $target = (float) $query->sum('amount');
        }

        return $this->eloficTargetLakhToRupees($target);
    }

    private function eloficPrimaryTargetTotal(string $fromdate, string $todate, ?string $branchName = null): float
    {
        if (isDistributorUser()) {
            return $this->eloficDistributorTargetTotal($fromdate, $todate, 'primary');
        }
        $monthNames = $this->eloficMonthlyBuckets($fromdate, $todate)->pluck('label')->map(function ($label) {
            return Carbon::createFromFormat('M y', $label)->format('M');
        })->values();

        $target = 0;
        if ($this->efHasTable('salestargetusers')) {
            $query = DB::table('salestargetusers');
            if ($this->efHasColumn('salestargetusers', 'type')) {
                $query->where('type', 'primary');
            }
            $this->eloficWhereTargetPeriod($query, 'salestargetusers', $fromdate, $todate);
            if ($branchName && $this->efHasColumn('salestargetusers', 'branch_id')) {
                $branchIds = DB::table('branches')->where('branch_name', $branchName)->pluck('id');
                if ($branchIds->isNotEmpty()) {
                    $query->whereIn('branch_id', $branchIds);
                }
            }
            if ($this->eloficApplyTargetUserScope($query, 'salestargetusers')) {
                $target += $this->eloficTargetLakhToRupees((float) $query->sum('target'));
            }
        }

        if ($target <= 0 && $this->efHasTable('branchwise_targets')) {
            $query = DB::table('branchwise_targets');
            if ($this->efHasColumn('branchwise_targets', 'type')) {
                $query->where('type', 'primary');
            }
            $this->eloficWhereTargetPeriod($query, 'branchwise_targets', $fromdate, $todate);
            if ($branchName) {
                $query->where('branch_name', $branchName);
            }
            if ($this->eloficApplyTargetUserScope($query, 'branchwise_targets')) {
                $target += $this->eloficTargetLakhToRupees((float) $query->sum('target'));
            }
        }

        return $target;
    }

    /**
     * Limits a target table to the scoped users. Returns false when the viewer is scoped but the
     * table has no user column (a branch-level target cannot be split per team, so it is skipped).
     */
    private function eloficApplyTargetUserScope($query, string $table): bool
    {
        $scopeIds = $this->eloficScopeUserIds();
        if ($scopeIds === null) {
            return true;
        }
        $column = $this->efHasColumn($table, 'user_id') ? 'user_id' : ($this->efHasColumn($table, 'userid') ? 'userid' : null);
        if (!$column) {
            return false;
        }
        $query->whereIn($table . '.' . $column, $scopeIds);

        return true;
    }

    /**
     * Limits a target table to exactly the months of the period, each month with its own year
     * (Apr 2025 … Mar 2026 for FY 25-26). Matching month IN (...) and year IN (...) separately
     * also pulled in Apr–Dec 2026, so a past FY showed the current FY's target.
     */
    private function eloficWhereTargetPeriod($query, string $table, string $fromdate, string $todate): void
    {
        $hasMonth = $this->efHasColumn($table, 'month');
        $hasYear = $this->efHasColumn($table, 'year');
        if (!$hasMonth && !$hasYear) {
            return;
        }
        if (!$hasYear) {
            $query->whereIn("{$table}.month", $this->eloficTargetMonthValues($fromdate, $todate));
            return;
        }
        if (!$hasMonth) {
            $query->whereIn(DB::raw("YEAR({$table}.year)"), $this->eloficTargetYears($fromdate, $todate));
            return;
        }

        $months = $this->eloficMonthlyBuckets($fromdate, $todate)
            ->map(fn ($bucket) => Carbon::parse($bucket['from'])->startOfMonth())
            ->unique(fn ($date) => $date->format('Y-m'));
        $query->where(function ($period) use ($months, $table) {
            foreach ($months as $date) {
                $period->orWhere(function ($month) use ($date, $table) {
                    $month->whereIn("{$table}.month", [$date->format('M'), $date->format('F'), $date->format('m'), $date->format('n')])
                        ->whereRaw("YEAR({$table}.year) = ?", [$date->year]);
                });
            }
        });
    }

    private function eloficTargetYears(string $fromdate, string $todate): array
    {
        return $this->eloficMonthlyBuckets($fromdate, $todate)
            ->map(fn ($bucket) => (int) Carbon::parse($bucket['from'])->format('Y'))
            ->unique()
            ->values()
            ->all();
    }

    private function eloficTargetMonthValues(string $fromdate, string $todate): array
    {
        return $this->eloficMonthlyBuckets($fromdate, $todate)
            ->flatMap(function ($bucket) {
                $date = Carbon::parse($bucket['from']);
                return [
                    $date->format('M'),
                    $date->format('F'),
                    $date->format('m'),
                    $date->format('n'),
                ];
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Dashboard responses are cached per endpoint + filter (+ viewer, for team-scoped roles) for a few minutes.
     * The key includes today's date so MTD / YTD roll over at midnight. Pass ?refresh=1 to rebuild.
     */
    private function eloficCachedJson(Request $request, string $name, int $ttlSeconds, \Closure $build)
    {
        $params = [
            'filterType' => strtoupper((string) $request->input('filterType', 'MTD')),
            'fromDate' => (string) $request->input('fromDate', ''),
            'toDate' => (string) $request->input('toDate', ''),
            'zoneId' => (string) $request->input('zoneId', ''),
            'fy' => (string) $request->input('fy', ''),
        ];
        // Scoped viewers (BM etc.) get their own cache entry; full-access roles share one.
        $scopeIds = $this->eloficScopeUserIds();
        $params['scope'] = isDistributorUser() ? 'd' . Auth::id() : ($scopeIds === null ? 'all' : 'u' . Auth::id());
        // bumped by every Primary Sales import so the dashboard shows new data at once
        $params['pv'] = Cache::get('elofic_dash:primary_version', 0);
        $key = 'elofic_dash:v3:' . $name . ':' . Carbon::today()->toDateString() . ':' . md5(json_encode($params));
        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        return response()->json(Cache::remember($key, $ttlSeconds, $build));
    }

    /** @var array<string, array{exists: bool, columns: array<string, bool>}> */
    private array $efSchema = [];

    /**
     * Schema::hasTable / hasColumn hit information_schema on every call; these are called inside loops,
     * so the column list of each table is cached (1 hour) and memoised per request.
     */
    private function efSchemaInfo(string $table): array
    {
        if (!isset($this->efSchema[$table])) {
            $this->efSchema[$table] = Cache::remember('elofic_dash:schema:' . $table, 3600, function () use ($table) {
                if (!\Schema::hasTable($table)) {
                    return ['exists' => false, 'columns' => []];
                }
                $columns = array_map('strtolower', \Schema::getColumnListing($table));
                return ['exists' => true, 'columns' => array_fill_keys($columns, true)];
            });
        }

        return $this->efSchema[$table];
    }

    private function efHasTable(string $table): bool
    {
        return $this->efSchemaInfo($table)['exists'];
    }

    private function efHasColumn(string $table, string $column): bool
    {
        return isset($this->efSchemaInfo($table)['columns'][strtolower($column)]);
    }

    /** Secondary sales (order_details.line_total) per month in one query: ['Y-m' => value]. */
    private function eloficSecondaryMonthly(string $fromdate, string $todate, ?int $zoneId = null): array
    {
        return $this->eloficOrderDetailsBase($fromdate, $todate, $zoneId)
            ->selectRaw("DATE_FORMAT(o.order_date, '%Y-%m') as ym, SUM(od.line_total) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /** Primary sales (net_amount) per month in one query: ['Y-m' => value]. */
    private function eloficPrimaryMonthly(string $fromdate, string $todate, ?string $branchName = null): array
    {
        return $this->eloficPrimarySalesBase($fromdate, $todate, $branchName)
            ->selectRaw("DATE_FORMAT(invoice_date, '%Y-%m') as ym, SUM(net_amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /**
     * Monthly series for the last three financial years (FY-2 .. current FY) from one per-month map.
     * $monthly is a callable (from, to) => ['Y-m' => value].
     */
    private function eloficYoySeries(string $todate, callable $monthly)
    {
        $to = Carbon::parse($todate);
        $currentFyStart = $to->month >= 4 ? $to->year : $to->year - 1;
        $values = $monthly(
            Carbon::create($currentFyStart - 2, 4, 1)->toDateString(),
            Carbon::create($currentFyStart + 1, 3, 31)->toDateString()
        );

        return collect([2, 1, 0])->map(function ($yearsBack) use ($currentFyStart, $values) {
            $fyStartYear = $currentFyStart - $yearsBack;
            $from = Carbon::create($fyStartYear, 4, 1)->toDateString();
            $to = Carbon::create($fyStartYear + 1, 3, 31)->toDateString();
            return [
                // financial year as "FY 25-26" (Apr 2025 - Mar 2026)
                'label' => 'FY ' . substr((string) $fyStartYear, -2) . '-' . substr((string) ($fyStartYear + 1), -2),
                'data' => $this->eloficMonthlyBuckets($from, $to)->map(fn ($bucket) => [
                    'label' => $bucket['label'],
                    'value' => $values[substr($bucket['from'], 0, 7)] ?? 0.0,
                ])->values(),
            ];
        })->values();
    }

    /**
     * Primary achievement per employee in at most two grouped queries.
     * Same matching rule as before: emp_code when the column exists and the user has a code, else sales_person = name.
     */
    private function eloficPrimaryAchievementByUser(string $fromdate, string $todate, $users): array
    {
        $hasCode = true; // always present in eloficPrimarySource()
        $hasPerson = true;
        $norm = fn ($value) => mb_strtolower(trim((string) $value));
        $usesCode = fn ($user) => $hasCode && !empty($user->employee_codes);

        $sumBy = function (string $column, array $values) use ($fromdate, $todate, $norm) {
            $totals = [];
            if (empty($values)) {
                return $totals;
            }
            $rows = $this->eloficPrimarySalesBase($fromdate, $todate)
                ->whereIn($column, $values)
                ->selectRaw("{$column} as k, SUM(net_amount) as total")
                ->groupBy($column)
                ->get();
            foreach ($rows as $row) {
                $key = $norm($row->k);
                $totals[$key] = ($totals[$key] ?? 0) + (float) $row->total;
            }
            return $totals;
        };

        $byCode = $sumBy('emp_code', $hasCode ? $users->filter($usesCode)->pluck('employee_codes')->unique()->values()->all() : []);
        $byPerson = $sumBy('sales_person', $hasPerson
            ? $users->reject($usesCode)->filter(fn ($user) => !empty($user->name))->pluck('name')->unique()->values()->all()
            : []);

        $result = [];
        foreach ($users as $user) {
            if ($usesCode($user)) {
                $result[$user->id] = $byCode[$norm($user->employee_codes)] ?? 0.0;
            } elseif ($hasPerson && !empty($user->name)) {
                $result[$user->id] = $byPerson[$norm($user->name)] ?? 0.0;
            } else {
                $result[$user->id] = 0.0;
            }
        }

        return $result;
    }

    /**
     * Employee targets (rupees) per user in grouped queries, for one type:
     *  secondary = sales_targets (untyped, legacy) + salestargetusers / branchwise_targets with type secondary or blank
     *  primary   = salestargetusers / branchwise_targets with type primary
     */
    private function eloficEmployeeTargetsByUser(string $fromdate, string $todate, array $userIds, string $type = 'secondary'): array
    {
        $targets = [];
        if (empty($userIds)) {
            return $targets;
        }
        $add = function ($rows) use (&$targets) {
            foreach ($rows as $userId => $amount) {
                $targets[$userId] = ($targets[$userId] ?? 0) + $this->eloficTargetLakhToRupees((float) $amount);
            }
        };
        // true when the table can hold this type of target (an untyped table only holds secondary targets)
        $ofType = function ($query, string $table) use ($type): bool {
            if (!$this->efHasColumn($table, 'type')) {
                return $type === 'secondary';
            }
            if ($type === 'primary') {
                $query->where("{$table}.type", 'primary');
            } else {
                $query->where(function ($typeQuery) use ($table) {
                    $typeQuery->where("{$table}.type", 'secondary')->orWhereNull("{$table}.type")->orWhere("{$table}.type", '');
                });
            }
            return true;
        };

        if ($type === 'secondary') {
            $add(DB::table('sales_targets')
                ->whereIn('userid', $userIds)
                ->whereBetween(DB::raw('DATE(startdate)'), [$fromdate, $todate])
                ->groupBy('userid')
                ->selectRaw('userid as uid, SUM(amount) as total')
                ->pluck('total', 'uid'));
        }

        if ($this->efHasTable('salestargetusers')) {
            $userColumn = $this->efHasColumn('salestargetusers', 'user_id') ? 'user_id' : ($this->efHasColumn('salestargetusers', 'userid') ? 'userid' : null);
            if ($userColumn) {
                $query = DB::table('salestargetusers')->whereIn($userColumn, $userIds);
                if ($ofType($query, 'salestargetusers')) {
                    $this->eloficWhereTargetPeriod($query, 'salestargetusers', $fromdate, $todate);
                    $add($query->groupBy($userColumn)->selectRaw("{$userColumn} as uid, SUM(target) as total")->pluck('total', 'uid'));
                }
            }
        }

        if ($this->efHasTable('branchwise_targets') && $this->efHasColumn('branchwise_targets', 'user_id')) {
            $query = DB::table('branchwise_targets')->whereIn('user_id', $userIds);
            if ($ofType($query, 'branchwise_targets')) {
                $this->eloficWhereTargetPeriod($query, 'branchwise_targets', $fromdate, $todate);
                $add($query->groupBy('user_id')->selectRaw('user_id as uid, SUM(target) as total')->pluck('total', 'uid'));
            }
        }

        return $targets;
    }

    private function eloficMonthlyBuckets(string $fromdate, string $todate)
    {
        $start = Carbon::parse($fromdate)->startOfMonth();
        $end = Carbon::parse($todate)->endOfMonth();
        $buckets = collect([]);

        while ($start->lte($end)) {
            $bucketFrom = $start->copy()->max(Carbon::parse($fromdate));
            $bucketTo = $start->copy()->endOfMonth()->min(Carbon::parse($todate));
            $buckets->push([
                'label' => $start->format('M y'),
                'from' => $bucketFrom->toDateString(),
                'to' => $bucketTo->toDateString(),
            ]);
            $start->addMonth();
        }

        return $buckets;
    }

    /*
    Primary Sales KPI
    */

    public function primarySalesKpiData(Request $request)
    {

        dd($request->all());
        $data = collect([]);
        $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d', strtotime(date("Y-m-d")));
        $userid = isset($request->user_id) ? $request->user_id : Auth::user()->id;
        $yearStartDate = date('Y-m-d', strtotime(date("Y-01-01")));
        $yearEndDate = date('Y-m-d', strtotime(date("Y-12-31")));
        $activeStartDate = date("Y-m-d", strtotime('-90 days'));
        $users = getUsersReportingToAuth($userid);
        $query_start_date = ($fromdate < $yearStartDate) ? $fromdate : $yearStartDate;
        $query_end_date = ($todate > $yearEndDate) ? $todate : $yearEndDate;
        $month_calendar = collect([]);
        $year_calendar = collect([]);

        for ($i = 1; $i <=  date('t'); $i++) {
            $month_calendar->push(['date' => date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }
        for ($i = 1; $i <= 12; $i++) {
            $year_calendar->push(['year' => date('Y'), 'month' => ($i < 10) ? '0' . $i : $i]);
        }

        // $orderDetails = OrderDetails::with(['orders','products','productdetails','orders.buyers'])->get();

        $orderDetails = OrderDetails::with(['orders', 'orders.sellers', 'orders.buyers', 'orders.createdbyname', 'orders.getuserdetails.getdivision', 'orders.buyers.customeraddress.cityname', 'orders.buyers.customeraddress.statename', 'products', 'products.productpriceinfo', 'orders.getuserdetails.getbranch', 'orders.sellers.customeraddress.cityname', 'orders.createdbyname.getbranch']);

        if ($request->user_id && $request->user_id != '' && $request->user_id != null) {
            $usersIds = User::where('id', $request->user_id)->where('sales_type', 'Secondary')->pluck('id');
        } else {
            $usersIds = User::with('attendance_details')->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->branch_id && $request->branch_id != '' && $request->branch_id != null) {
            $usersIds = User::where('branch_id', $request->branch_id)->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->division_id && $request->division_id != '' && $request->division_id != null) {
            $usersIds = User::where('division_id', $request->division_id)->where('sales_type', 'Secondary')->pluck('id');
        }

        if ($request->financial_year && $request->financial_year != '' && $request->financial_year != null) {
            $f_year_array = explode('-', $request->financial_year);

            $financial_year_start = $f_year_array[0] . '-04-01';
            $financial_year_end = $f_year_array[1] . '-03-31';

            $orderDetails->whereHas('orders', function ($query) use ($financial_year_end) {
                $query->where('order_date', '>=', $financial_year_start)
                    ->where('order_date', '<=', $financial_year_end);
            });
        }


        if ($request->month && $request->month != '' && $request->month != null) {
            $query->where('month', $request->month);
        }

        // user with secondary sales type
        $employeeIds = EmployeeDetail::whereIn('user_id', $usersIds)->pluck('customer_id');
        $customerIds = Customers::whereIn('id', $employeeIds)->pluck('id');

        $registeredRetailerCount = $customerIds->count();

        $activeRetailerCount = $orderDetails->whereHas('orders', function ($query) use ($customerIds) {
            $query->whereIn('buyer_id', $customerIds);
        })->count();

        $activeRetailerPercent = 0;
        if ($registeredRetailerCount > 0) {
            $activeRetailerPercent = number_format((float)(($activeRetailerCount / $registeredRetailerCount) * 100), 2, '.', '');
        }

        $transactionHistory = TransactionHistory::with('customer')->get();

        $nosOfRetailerRegistredSaarthi = $transactionHistory->whereIn('customer_id', $customerIds)->count();

        $nosOfRetailerRegistredSaarthiPercent = 0;
        if ($registeredRetailerCount > 0) {
            $nosOfRetailerRegistredSaarthiPercent =  number_format((float)(($nosOfRetailerRegistredSaarthi / $registeredRetailerCount) * 100), 2, '.', '');
        }

        $orderTarget = SalesTargetUsers::where('type', 'secondary')->whereIn('user_id', $customerIds)->sum('target');

        $orderAchievement = $orderDetails->where(function ($query) use ($customerIds) {
            $query->whereHas('orders', function ($subquery) use ($customerIds) {
                $subquery->whereIn('buyer_id', $customerIds);
            });
        })->sum('line_total');

        $achievementPercent = 0;
        if ($orderTarget > 0) {
            $achievementPercent = number_format((float)(($orderAchievement / $orderTarget) * 100), 2, '.', '');
        }

        $attendanceCount = Attendance::whereIn('user_id', $usersIds)->groupBy('user_id')->count();
        $totalUsers = $usersIds->count();

        $avgWorkingDays = 0;
        if ($totalUsers > 0) {
            $avgWorkingDays = number_format((float)($attendanceCount / $totalUsers));
        }

        $totalOrders = $orderDetails->where(function ($query) use ($usersIds) {
            $query->whereHas('orders', function ($subquery) use ($usersIds) {
                $subquery->whereIn('buyer_id', $usersIds);
            });
        })->count();

        $averageVisits = VisitReport::whereIn('user_id', $usersIds)->count();


        $perDayAverageSales = ($avgWorkingDays > 0) ? number_format((float)($totalOrders / $avgWorkingDays)) : '0';
        $perDayAverageVisit = ($averageVisits > 0) ?  number_format((float)($totalOrders / $averageVisits)) : '0';
        $data['registeredRetailerCount'] = $registeredRetailerCount;
        $data['activeRetailerCount'] = $activeRetailerCount;
        $data['activeRetailerPercent'] = $activeRetailerPercent;
        $data['nosOfRetailerRegistredSaarthi'] = $nosOfRetailerRegistredSaarthi;
        $data['nosOfRetailerRegistredSaarthiPercent'] = $nosOfRetailerRegistredSaarthiPercent;

        $data['orderTarget'] = $orderTarget;
        $data['orderAchievement'] = $orderAchievement;
        $data['achievementPercent'] = $achievementPercent;
        $data['perDayAverageSales'] = $perDayAverageSales;
        $data['perDayAverageVisit'] = $perDayAverageVisit;

        return response()->json($data);
    }


    public function visitors(VisitorDataTable $dataTable)
    {
        abort_if(Gate::denies('visitor_log_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return $dataTable->render('visitor.index');
    }

    public function dealer_dashboard(Request $request)
    {
        abort_if(Gate::denies('dealer_dashboard'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $dealer_poster_setting = DealerPortalSettings::first();
        $all_customer_ids = ParentDetail::where('parent_id', Auth::user()->customerid)->pluck('customer_id')->toArray();
        $all_customer_ids[] = Auth::user()->customerid;
        $today = now();
        $startOfQuarter = $today->copy()->startOfQuarter();
        $endOfQuarter = $today->copy()->endOfQuarter();
        $startOfFinancialYear = $today->month >= 4
            ? Carbon::create($today->year, 4, 1)
            : Carbon::create($today->year - 1, 4, 1);

        if (isDistributorUser()) {
            // users.customerid is a master_distributors id: its sales are the SAP lines of its Bill to code
            $sap = fn () => DB::table('sap_primary_sales')->whereIn('bill_to_code', authDistributorCodes());
            $salesSummary = [
                'month' => $sap()->whereBetween('posting_date', [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()])
                    ->sum('value_after_discount') / 100000,
                'quarter' => $sap()->whereBetween('posting_date', [$startOfQuarter->toDateString(), $endOfQuarter->toDateString()])
                    ->sum('value_after_discount') / 100000,
                'financial_year' => $sap()->whereBetween('posting_date', [$startOfFinancialYear->toDateString(), $today->toDateString()])
                    ->sum('value_after_discount') / 100000,
            ];

            return view('dashboard.dealer_dashboard', compact('dealer_poster_setting', 'salesSummary'));
        }

        $salesSummary = [
            'month' => DB::table('primary_sales')
                ->whereMonth('invoice_date', $today->month)
                ->whereYear('invoice_date', $today->year)
                ->whereIn('customer_id', $all_customer_ids)
                ->sum('net_amount') / 100000,

            'quarter' => DB::table('primary_sales')
                ->whereBetween('invoice_date', [$startOfQuarter, $endOfQuarter])
                ->whereIn('customer_id', $all_customer_ids)
                ->sum('net_amount') / 100000,

            'financial_year' => DB::table('primary_sales')
                ->whereBetween('invoice_date', [$startOfFinancialYear, $today])
                ->whereIn('customer_id', $all_customer_ids)
                ->sum('net_amount') / 100000,
        ];

        return view('dashboard.dealer_dashboard', compact('dealer_poster_setting', 'salesSummary'));
    }
}
