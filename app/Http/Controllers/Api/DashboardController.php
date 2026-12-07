<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SendNotifications;
use App\Models\Address;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


use Validator;
use Gate;
use App\Models\User;
use App\Models\Attendance;
use App\Models\BeatSchedule;
use App\Models\BeatCustomer;
use App\Models\BeatUser;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\Sales;
use App\Models\CheckIn;
use App\Models\CompOffLeave;
use App\Models\CustomerDetails;
use App\Models\Payment;
use App\Models\PaymentDetail;
use App\Models\SalesTarget;
use App\Models\Customers;
use App\Models\DealerAppointment;
use App\Models\Division;
use App\Models\Expenses;
use App\Models\LoyaltyAppSetting;
use App\Models\ParentDetail;
use App\Models\Pincode;
use App\Models\Redemption;
use App\Models\SalesTargetUsers;
use App\Models\State;
use App\Models\TourProgramme;
use App\Models\TransactionHistory;
use Carbon\Carbon;
use App\Models\FieldKonnectAppSetting;
use App\Models\PrimarySales;
use App\Models\SapPrimarySale;
use App\Services\TargetAchievementService;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->users = new User();


        $this->successStatus = 200;
        $this->created = 201;
        $this->accepted = 202;
        $this->noContent = 204;
        $this->badrequest = 400;
        $this->unauthorized = 401;
        $this->notFound = 404;
        $this->notactive = 406;
        $this->internalError = 500;
    }

    public function dashboard(Request $request)
    {
        try {
            $user_id = $request->user()->id;
            $filter_date = $request->input('filter_date');
            $fromdate = isset($request->fromdate) ? date('Y-m-d', strtotime($request->fromdate)) : date('Y-m-d');
            $todate = isset($request->todate) ? date('Y-m-d', strtotime($request->todate)) : date('Y-m-d');
            $year = (date('m') > 3) ? date("Y", strtotime("+ 1 year")) : date('Y');
            $lastyear = (date('m') < 4) ? date("Y", strtotime("- 1 year")) : date('Y');
            switch ($filter_date) {
                case 'Today':
                    $fromdate = date('Y-m-d');
                    $todate = date('Y-m-d');
                    break;
                case 'This Month':
                    $fromdate = date('Y-m-01');
                    $todate = date('Y-m-t');
                    break;
                case 'Last Month':
                    $fromdate = date('Y-m-d', strtotime('first day of last month'));
                    $todate = date('Y-m-t', strtotime('last month'));
                    break;
                case 'Quarter 1':
                    $fromdate = date('Y-m-d', strtotime(date('Y') . '-04-01'));
                    $todate = date('Y-m-d', strtotime(date('Y') . '-06-30'));
                    break;
                case 'Quarter 2':
                    $fromdate = date('Y-m-d', strtotime(date('Y') . '-07-01'));
                    $todate = date('Y-m-d', strtotime(date('Y') . '-09-30'));
                    break;
                case 'Quarter 3':
                    $fromdate = date('Y-m-d', strtotime(date('Y') . '-10-01'));
                    $todate = date('Y-m-d', strtotime(date('Y') . '-12-31'));
                    break;
                case 'Quarter 4':
                    $fromdate = date('Y-m-d', strtotime($year . '-01-01'));
                    $todate = date('Y-m-d', strtotime($year . '-03-31'));
                    break;
                case 'YTM':
                    $fromdate = date('Y-m-d', strtotime($lastyear . '-04-01'));
                    $todate = date('Y-m-t', strtotime('last month'));
                    break;
                case 'Last Year':
                    $fromdate = date('Y-m-d', strtotime($lastyear . '-04-01'));
                    $todate = date('Y-m-d', strtotime($year . '-03-31'));
                    break;
                default:
                    $fromdate = date('Y-m-d');
                    $todate = date('Y-m-d');
                    break;
            }
            $punchin = Attendance::where('user_id', $user_id)->whereDate('punchin_date', getcurentDate())->select('id', 'punchin_time', 'punchout_time', 'working_type', 'flag')->first();
            $orders = Order::where(function ($query) use ($user_id, $fromdate, $todate) {
                $query->where('created_by', '=', $user_id);
                if (!empty($fromdate) && !empty($todate)) {
                    $query->whereDate('order_date', '>=', $fromdate);
                    $query->whereDate('order_date', '<=', $todate);
                    //$query->whereBetween('order_date', [$fromdate, $todate]);
                }
            })
                ->select('grand_total', 'id', 'buyer_id', 'beatscheduleid')->get();

            $achievement = !empty($orders) ? $orders->sum('grand_total') : 0;
            $target = SalesTarget::where('userid', '=', $user_id)
                ->whereYear('startdate', '=', date('Y', strtotime($fromdate)))
                ->whereMonth('startdate', '=', date('m', strtotime($fromdate)))
                ->sum('amount');

            $sales = Sales::where(function ($query) use ($user_id, $fromdate, $todate) {
                $query->where('created_by', '=', $user_id);
                if (!empty($fromdate) && !empty($todate)) {
                    $query->whereDate('invoice_date', '>=', $fromdate);
                    $query->whereDate('invoice_date', '<=', $todate);
                    //$query->whereBetween('invoice_date', [$fromdate, $todate]);
                }
            })->select('grand_total', 'order_id', 'id')->get();
            $sales_amount = !empty($sales) ? $sales->sum('grand_total') : 0;

            $beatschedule = BeatSchedule::with('beatcustomers')->where(function ($query) use ($fromdate, $todate, $user_id) {
                if (!empty($fromdate) && !empty($todate)) {
                    $query->whereDate('beat_date', '>=', $fromdate);
                    $query->whereDate('beat_date', '<=', $todate);
                    //$query->whereBetween('beat_date', [$fromdate, $todate]);
                }
                $query->where('user_id', '=', $user_id);
            })
                ->select('id', 'beat_id')
                ->get();
            $total_beat_counter = 0;
            $total_visited_counter = 0;
            if (!empty($beatschedule)) {
                foreach ($beatschedule as $key => $counter) {
                    $total_visited_counter += $counter['beatcheckininfo']->unique('customer_id', 'checkin_date')->count();
                    $total_beat_counter += count($counter['beatcustomers']);
                }
            }
            //Assign Counter
            $assign_counter = Customers::where('executive_id', '=', $user_id)->count();
            $new_added_counter = Customers::where(function ($query) use ($fromdate, $todate, $user_id) {
                if (!empty($fromdate) && !empty($todate)) {
                    $query->whereDate('created_at', '>=', $fromdate);
                    $query->whereDate('created_at', '<=', $todate);

                    //$query->whereBetween('created_at', [$fromdate, $todate]);
                }
                $query->where('created_by', '=', $user_id);
            })->count();
            $active_counter = $orders->unique('buyer_id')->count();
            // Payment 
            $collectionamount = PaymentDetail::whereIn('sales_id', $sales->pluck('id'))->sum('amount');
            //Working Days
            $workings = Attendance::where(function ($query) use ($user_id, $fromdate, $todate) {
                $query->where('user_id', '=', $user_id);
                $query->where('working_type', '=', 'fields');
                if (!empty($fromdate) && !empty($todate)) {
                    $query->whereDate('punchin_date', '>=', $fromdate);
                    $query->whereDate('punchin_date', '<=', $todate);
                    //$query->whereBetween('punchin_date', [$fromdate, $todate]);
                }
            })
                ->select('id', 'worked_time')->get();

            $attendances = $workings->map(function ($item) {
                $days = 0;
                switch ($item->worked_time) {
                    case (date('H', strtotime($item->worked_time))  >= 4 && date('H', strtotime($item->worked_time)) < 7):
                        $days = 0.5;
                        break;
                    case (date('H', strtotime($item->worked_time)) >= 7):
                        $days = 1;
                        break;
                    default:
                        break;
                }
                $item['working_days'] = $days;
                return $item;
            });
            $avgsales = ($achievement > 0 && $attendances->sum('working_days') > 0) ? $achievement / $attendances->sum('working_days') : 0;
            $data = collect([
                'punchin_id' => (!empty($punchin['id'])) ? $punchin['id'] : '',
                'punchin' => (!empty($punchin['punchin_time'])) ? true : false,
                'punchin_flag' => (!empty($punchin['flag'])) ? true : false,
                'punchout' => (!empty($punchin['punchout_time'])) ? true : false,
                'working_type' => (!empty($punchin['working_type'])) ? $punchin['working_type'] : '',
                'buyer' => 'Retailer',
                'seller' => 'Distributor',
                'totalcounter' => $total_beat_counter,
                'visitcounter' => $total_visited_counter,
                'adherence' => ($total_beat_counter >= 1) ? number_format((float)($total_visited_counter * 100) / $total_beat_counter, 1, '.', '') . ' %'  : '',
                'productive_counter' => (string)$active_counter,
                'productivity' => ($total_visited_counter >= 1) ? number_format((float)($orders->unique('buyer_id', 'beatscheduleid')->count() * 100) / $total_visited_counter, 1, '.', '') . ' %'  : '',
                'target_amount' => amountConversion($target),
                'achievement_amount' => amountConversion($achievement),
                'achievement_percent' => ($target >= 1) ? ($achievement * 100) / $target : 0,
                'target' => $target,
                'achievement' => $achievement,
                'orders_count' => $orders->count(),
                'outstanding_amount' => (string)($sales_amount - $collectionamount),
                'new_added_counter' => $new_added_counter,
                'active_counter_percent' => ($active_counter >= 1 && $assign_counter >= 1) ? number_format((float)($active_counter * 100) / $assign_counter, 1, '.', '') . ' %'  : '',
                'uniquesku_qty' => 0,
                'sales_amount' => amountConversion($sales_amount),
                'average_sales' => amountConversion($avgsales),
                'collection_amount' => amountConversion($collectionamount),
            ]);
            return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function dashboardSummary(Request $request)
    {
        try {
            $period = strtoupper($request->input('filterType', 'MTD'));
            $skuMetric = strtolower($request->input('metric', 'value'));
            if (!in_array($skuMetric, ['value', 'quantity'], true)) {
                $skuMetric = 'value';
            }
            $activityPeriod = strtolower($request->input('activityPeriod', 'today'));
            if (!in_array($activityPeriod, ['today', 'month', 'year'], true)) {
                $activityPeriod = 'today';
            }
            $today = Carbon::today();

            if ($period === 'YTD') {
                $financialYearStart = $today->month >= 4 ? $today->year : $today->year - 1;
                $fromDate = Carbon::create($financialYearStart, 4, 1)->startOfDay();
            } else {
                $period = 'MTD';
                $fromDate = $today->copy()->startOfMonth()->startOfDay();
            }

            $toDate = $today->copy()->endOfDay();
            $activeFrom = $today->copy()->subMonths(3)->startOfDay();
            $reportingUserIds = getUsersReportingToAuth($request->user()->id);

            $primaryPartners = DB::table('master_distributors')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->count();

            $activePrimaryPartners = SapPrimarySale::dashboardQuery()
                ->whereBetween('invoice_date', [$activeFrom->toDateString(), $today->toDateString()])
                ->whereNotNull('dealer')
                ->where('dealer', '!=', '')
                ->distinct('dealer')
                ->count('dealer');

            $secondaryPartnersQuery = DB::table('secondary_customers')
                ->whereBetween('created_at', [$fromDate, $toDate]);
            if (!empty($reportingUserIds)) {
                $secondaryPartnersQuery->whereIn('created_by', $reportingUserIds);
            }
            $secondaryPartners = (int) $secondaryPartnersQuery->count();

            // Include partners created by the logged-in user and everyone in
            // their reporting hierarchy for the selected MTD/YTD period.
            $secondaryPartnerCreatorIds = collect($reportingUserIds)
                ->push($request->user()->id)
                ->filter()
                ->unique()
                ->values()
                ->all();
            $secondaryPartnerTypeCounts = DB::table('secondary_customers')
                ->whereIn('created_by', $secondaryPartnerCreatorIds)
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->whereNotNull('type')
                ->where('type', '!=', '')
                ->select('type', DB::raw('COUNT(*) as total'))
                ->groupBy('type')
                ->pluck('total', 'type');
            $activeSecondaryPartnerTypeCounts = DB::table('secondary_customers as sc')
                ->whereIn('sc.created_by', $secondaryPartnerCreatorIds)
                ->whereBetween('sc.created_at', [$fromDate, $toDate])
                ->whereNotNull('sc.type')
                ->where('sc.type', '!=', '')
                ->whereExists(function ($query) use ($activeFrom, $today) {
                    $query->select(DB::raw(1))
                        ->from('orders as o')
                        ->whereColumn('o.buyer_id', 'sc.id')
                        ->whereBetween('o.order_date', [
                            $activeFrom->toDateString(),
                            $today->toDateString(),
                        ])
                        ->whereNull('o.deleted_at');
                })
                ->select('sc.type', DB::raw('COUNT(*) as total'))
                ->groupBy('sc.type')
                ->get()
                ->mapWithKeys(fn ($item) => [(string) $item->type => (int) $item->total]);
            $secondaryPartnerTypes = DB::table('secondary_customers')
                ->whereNotNull('type')
                ->where('type', '!=', '')
                ->distinct()
                ->orderBy('type')
                ->pluck('type')
                ->map(fn ($type) => [
                    'id' => strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $type)),
                    'label' => ucwords(strtolower((string) $type)),
                    'count' => (int) ($secondaryPartnerTypeCounts[$type] ?? 0),
                    'active_count' => (int) ($activeSecondaryPartnerTypeCounts[$type] ?? 0),
                ])
                ->sort(function ($first, $second) {
                    $countOrder = $second['count'] <=> $first['count'];

                    return $countOrder !== 0
                        ? $countOrder
                        : strcmp($first['label'], $second['label']);
                })
                ->values();
            $loggedInUserSecondaryTotal = (int) $secondaryPartnerTypeCounts->sum();
            $loggedInUserActiveSecondaryTotal = (int) $activeSecondaryPartnerTypeCounts->sum();

            // Keep the active count in the same partner cohort as the selected
            // summary period. Previously this counted every buyer who ordered in
            // the last three months, so MTD and YTD always showed the same value.
            $activeSecondaryPartners = DB::table('orders as o')
                ->join('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
                ->whereBetween('sc.created_at', [$fromDate, $toDate])
                ->whereBetween('o.order_date', [$activeFrom->toDateString(), $today->toDateString()])
                ->whereNull('o.deleted_at')
                ->when(!empty($reportingUserIds), fn ($query) => $query->whereIn('sc.created_by', $reportingUserIds))
                ->distinct('o.buyer_id')
                ->count('o.buyer_id');

            $secondaryAddedToday = DB::table('secondary_customers')
                ->whereDate('created_at', $today->toDateString())
                ->when(!empty($reportingUserIds), fn ($query) => $query->whereIn('created_by', $reportingUserIds))
                ->count();

            $periodOrders = DB::table('orders')
                ->whereBetween('order_date', [$fromDate->toDateString(), $today->toDateString()])
                ->whereNull('deleted_at')
                ->when(!empty($reportingUserIds), fn ($query) => $query->whereIn('created_by', $reportingUserIds));
            $secondaryUniqueCustomersOrdered = (int) (clone $periodOrders)
                ->whereNotNull('buyer_id')
                ->distinct('buyer_id')
                ->count('buyer_id');
            $secondaryOrderCount = (int) (clone $periodOrders)->count();

            $periodOrderDetails = DB::table('order_details as od')
                ->join('orders as o', 'o.id', '=', 'od.order_id')
                ->whereBetween('o.order_date', [$fromDate->toDateString(), $today->toDateString()])
                ->whereNull('o.deleted_at')
                ->when(!empty($reportingUserIds), fn ($query) => $query->whereIn('o.created_by', $reportingUserIds));
            $secondaryOrderQuantity = (float) (clone $periodOrderDetails)->sum('od.quantity');
            $secondaryOrderValue = (float) (clone $periodOrderDetails)->sum('od.line_total');

            $topPerformingSkus = (clone $periodOrderDetails)
                ->join('products as p', 'p.id', '=', 'od.product_id')
                ->whereNotNull('od.product_id')
                ->select([
                    'p.id',
                    'p.product_name as sku_name',
                    DB::raw('SUM(od.quantity) as total_quantity'),
                    DB::raw('SUM(od.line_total) as total_value'),
                ])
                ->groupBy('p.id', 'p.product_name')
                ->orderByRaw($skuMetric === 'quantity'
                    ? 'SUM(od.quantity) DESC'
                    : 'SUM(od.line_total) DESC')
                ->limit(5)
                ->get()
                ->map(function ($sku) {
                    return [
                        'id' => (int) $sku->id,
                        'sku_name' => $sku->sku_name,
                        'total_quantity' => (float) $sku->total_quantity,
                        'total_value' => (float) $sku->total_value,
                    ];
                })
                ->values();

            if ($activityPeriod === 'year') {
                $activityFromDate = $today->copy()->startOfYear();
            } elseif ($activityPeriod === 'month') {
                $activityFromDate = $today->copy()->startOfMonth();
            } else {
                $activityFromDate = $today->copy()->startOfDay();
            }

            $promotionalActivityCounts = DB::table('promotional_activities')
                ->whereBetween('activity_date', [
                    $activityFromDate->toDateString(),
                    $today->toDateString(),
                ])
                ->when(!empty($reportingUserIds), fn ($query) => $query->whereIn('created_by', $reportingUserIds))
                ->whereIn('activity_type', [
                    'Tent Meet',
                    'Van Activity',
                    'Mechanic Meet',
                    'Retailer Meet',
                ])
                ->selectRaw('activity_type, COUNT(*) as total')
                ->groupBy('activity_type')
                ->pluck('total', 'activity_type');

            $complaints = DB::table('complaints')
                ->whereBetween('created_at', [$fromDate, $toDate]);
            $totalComplaints = (int) (clone $complaints)->count();
            $pendingComplaints = (int) (clone $complaints)->whereIn('complaint_status', [0, 1])->count();
            $closedComplaints = max(0, $totalComplaints - $pendingComplaints);
            $complaintStatusLabels = [
                0 => 'Open',
                1 => 'Pending',
                2 => 'In Process',
                3 => 'Cancelled',
                4 => 'Closed',
                5 => 'Rejected',
            ];
            $complaintStatusCounts = (clone $complaints)
                ->select('complaint_status', DB::raw('COUNT(*) as total'))
                ->groupBy('complaint_status')
                ->orderBy('complaint_status')
                ->get()
                ->mapWithKeys(fn ($item) => [
                    (string) $item->complaint_status => (int) $item->total,
                ]);
            $complaintStatuses = collect([1, 4, 5])
                ->merge($complaintStatusCounts->keys())
                ->unique()
                ->values();
            $complaintBreakdown = $complaintStatuses
                ->map(function ($rawStatus) use ($complaintStatusLabels, $complaintStatusCounts) {
                    $status = is_numeric($rawStatus) ? (int) $rawStatus : (string) $rawStatus;

                    return [
                        'id' => 'status_' . $status,
                        'status' => $status,
                        'label' => $complaintStatusLabels[$status]
                            ?? (is_string($status) ? ucfirst($status) : 'Status ' . $status),
                        'count' => (int) ($complaintStatusCounts->get((string) $status) ?? 0),
                    ];
                })
                ->values();

            $expenses = DB::table('expenses')
                ->whereBetween('date', [$fromDate->toDateString(), $today->toDateString()])
                ->whereIn('user_id', $secondaryPartnerCreatorIds);
            $totalExpense = (float) (clone $expenses)->sum('claim_amount');
            $approvedExpense = (float) (clone $expenses)
                ->where(function ($query) {
                    $query->where('checker_status', 1)
                        ->orWhere('accountant_status', 1);
                })
                ->sum(DB::raw('COALESCE(approve_amount, claim_amount, 0)'));
            $expenseStatusLabels = [
                0 => 'Pending',
                1 => 'Approved',
                2 => 'Rejected',
                3 => 'Checked',
                4 => 'Checked By Reporting',
                5 => 'Processed',
            ];
            $expenseStatusData = (clone $expenses)
                ->select(
                    'checker_status',
                    DB::raw('COUNT(*) as total_count'),
                    DB::raw('SUM(COALESCE(claim_amount, 0)) as total_amount')
                )
                ->groupBy('checker_status')
                ->get()
                ->keyBy(fn ($item) => (string) $item->checker_status);
            $expenseStatuses = collect([0, 1, 2, 3, 4])
                ->merge($expenseStatusData->keys())
                ->unique()
                ->values();
            $expenseBreakdown = $expenseStatuses
                ->map(function ($rawStatus) use ($expenseStatusLabels, $expenseStatusData) {
                    $status = is_numeric($rawStatus) ? (int) $rawStatus : (string) $rawStatus;
                    $statusData = $expenseStatusData->get((string) $status);

                    return [
                        'id' => 'expense_status_' . $status,
                        'status' => $status,
                        'label' => $expenseStatusLabels[$status]
                            ?? (is_string($status) ? ucfirst($status) : 'Status ' . $status),
                        'count' => (int) ($statusData->total_count ?? 0),
                        'amount' => (float) ($statusData->total_amount ?? 0),
                    ];
                })
                ->values();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'period' => $period,
                    'from_date' => $fromDate->toDateString(),
                    'to_date' => $today->toDateString(),
                    'primary_partners' => [
                        'total' => (int) $primaryPartners,
                        'active_last_3_months' => (int) $activePrimaryPartners,
                    ],
                    'secondary_partners' => [
                        'total' => $secondaryPartners,
                        'active_last_3_months' => (int) $activeSecondaryPartners,
                    ],
                    'secondary_partner_types' => [
                        'total' => $loggedInUserSecondaryTotal,
                        'active' => $loggedInUserActiveSecondaryTotal,
                        'items' => $secondaryPartnerTypes,
                    ],
                    'secondary_partner_details' => [
                        'total_customers' => $secondaryPartners,
                        'added_today' => (int) $secondaryAddedToday,
                        'unique_customers_ordered' => $secondaryUniqueCustomersOrdered,
                        'orders' => $secondaryOrderCount,
                        'quantity' => $secondaryOrderQuantity,
                        'value' => $secondaryOrderValue,
                    ],
                    'top_performing_skus' => $topPerformingSkus,
                    'promotional_activities' => [
                        'period' => $activityPeriod,
                        'from_date' => $activityFromDate->toDateString(),
                        'to_date' => $today->toDateString(),
                        'counts' => [
                            'tent_meet' => (int) ($promotionalActivityCounts['Tent Meet'] ?? 0),
                            'van_activity' => (int) ($promotionalActivityCounts['Van Activity'] ?? 0),
                            'mechanic_meet' => (int) ($promotionalActivityCounts['Mechanic Meet'] ?? 0),
                            'retailer_meet' => (int) ($promotionalActivityCounts['Retailer Meet'] ?? 0),
                        ],
                    ],
                    'complaints' => [
                        'total' => $totalComplaints,
                        'pending' => $pendingComplaints,
                        'closed' => $closedComplaints,
                        'items' => $complaintBreakdown,
                    ],
                    'expenses' => [
                        'total' => $totalExpense,
                        'total_count' => (int) (clone $expenses)->count(),
                        'approved' => $approvedExpense,
                        'items' => $expenseBreakdown,
                    ],
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    public function salesPerformance(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'period' => 'nullable|in:MTD,YTD,mtd,ytd',
                'branch_id' => 'nullable|integer',
                'designation_id' => 'nullable|integer',
                'user_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors(),
                ], $this->badrequest);
            }

            $period = strtoupper($request->input('period', 'MTD'));
            $today = Carbon::today();
            if ($period === 'YTD') {
                $financialYearStart = $today->month >= 4 ? $today->year : $today->year - 1;
                $fromDate = Carbon::create($financialYearStart, 4, 1)->startOfDay();
            } else {
                $period = 'MTD';
                $fromDate = $today->copy()->startOfMonth()->startOfDay();
            }

            $reportingUserIds = getUsersReportingToAuth($request->user()->id);
            // only users who have primary customers (master_distributors.sales_executive_id) assigned
            $targetService = new TargetAchievementService;
            $distributorCounts = $targetService->assignedDistributorCounts();
            $baseUsers = User::with([
                'getbranch:id,branch_name',
                'getdesignation:id,designation_name',
                'reportinginfo:id,name',
            ])
                ->whereIn('id', $reportingUserIds)
                ->whereIn('id', array_keys($distributorCounts))
                ->where('active', 'Y')
                ->orderBy('name');

            $filterUsers = (clone $baseUsers)->get();
            $userOptions = $filterUsers->map(fn ($user) => [
                'id' => (int) $user->id,
                'name' => $user->name,
            ])->values();
            $branchOptions = $filterUsers
                ->filter(fn ($user) => !empty($user->getbranch))
                ->map(fn ($user) => [
                    'id' => (int) $user->getbranch->id,
                    'name' => $user->getbranch->branch_name,
                ])
                ->unique('id')
                ->values();
            $designationOptions = $filterUsers
                ->filter(fn ($user) => !empty($user->getdesignation))
                ->map(fn ($user) => [
                    'id' => (int) $user->getdesignation->id,
                    'name' => $user->getdesignation->designation_name,
                ])
                ->unique('id')
                ->values();

            if ($request->filled('branch_id')) {
                $baseUsers->where('branch_id', $request->integer('branch_id'));
            }
            if ($request->filled('designation_id')) {
                $baseUsers->where('designation_id', $request->integer('designation_id'));
            }
            if ($request->filled('user_id')) {
                $baseUsers->where('id', $request->integer('user_id'));
            }

            $users = $baseUsers->get();
            $userIds = $users->pluck('id');
            $monthFromDate = $today->copy()->startOfMonth()->toDateString();
            $workingDaysTotal = 0;
            for ($day = $today->copy()->startOfMonth(); $day->lte($today->copy()->endOfMonth()); $day->addDay()) {
                if (!$day->isSunday()) {
                    $workingDaysTotal++;
                }
            }

            // months of the period (MTD = this month, YTD = April .. this month): 'Y-m' => [month name, year]
            $periodMonths = [];
            for ($month = $fromDate->copy()->startOfMonth(); $month->lte($today); $month->addMonth()) {
                $periodMonths[$month->format('Y-m')] = [$month->format('M'), (int) $month->format('Y')];
            }
            $currentYm = $today->format('Y-m');

            // primary targets (salestargetusers, type = primary, in lakh) per user and month
            $primaryTargets = [];
            if ($userIds->isNotEmpty()) {
                DB::table('salestargetusers')
                    ->whereIn('user_id', $userIds)
                    ->whereRaw("LOWER(TRIM(type)) = 'primary'")
                    ->where(function ($query) use ($periodMonths) {
                        foreach (collect($periodMonths)->groupBy(1) as $year => $months) {
                            $query->orWhere(fn ($q) => $q->where('year', $year)->whereIn('month', $months->pluck(0)->all()));
                        }
                    })
                    ->groupBy('user_id', 'month', 'year')
                    ->selectRaw('user_id, month, year, SUM(target) as total')
                    ->get()
                    ->each(function ($row) use (&$primaryTargets) {
                        $ym = Carbon::parse('1 ' . trim((string) $row->month) . ' ' . (int) $row->year)->format('Y-m');
                        $primaryTargets[$row->user_id][$ym] = ($primaryTargets[$row->user_id][$ym] ?? 0) + (float) $row->total * 100000;
                    });
            }

            // primary achievement = SAP primary sales of the user's distributors (same rule as the target report)
            $primaryAchievements = $users->isNotEmpty()
                ? $targetService->primaryByUserMonth($users, $fromDate->toDateString(), $today->toDateString())
                : [];

            $periodOrderStats = DB::table('orders')
                ->whereIn('created_by', $userIds)
                ->whereBetween('order_date', [$fromDate->toDateString(), $today->toDateString()])
                ->whereNull('deleted_at')
                ->selectRaw('created_by, COUNT(*) as total_orders')
                ->groupBy('created_by')
                ->get()
                ->keyBy('created_by');
            $todaySales = DB::table('orders')
                ->whereIn('created_by', $userIds)
                ->whereDate('order_date', $today->toDateString())
                ->whereNull('deleted_at')
                ->selectRaw('created_by, SUM(grand_total) as total')
                ->groupBy('created_by')
                ->pluck('total', 'created_by');
            $customerCounts = DB::table('secondary_customers')
                ->whereIn('created_by', $userIds)
                ->selectRaw('created_by, COUNT(*) as total')
                ->groupBy('created_by')
                ->pluck('total', 'created_by');
            $workingDays = DB::table('attendances')
                ->whereIn('user_id', $userIds)
                ->whereBetween('punchin_date', [$monthFromDate, $today->toDateString()])
                ->whereNotNull('punchin_time')
                ->where(function ($query) {
                    $query->whereNull('working_type')
                        ->orWhere(function ($workingTypeQuery) {
                            $workingTypeQuery->where('working_type', 'not like', '%Leave%')
                                ->where('working_type', 'not like', '%Holiday%');
                        });
                })
                ->selectRaw('user_id, COUNT(DISTINCT punchin_date) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');
            $uniqueVisitColumn = \Schema::hasColumn('check_in', 'entity_id')
                ? 'COALESCE(entity_id, customer_id)'
                : 'customer_id';
            $visitStats = DB::table('check_in')
                ->whereIn('user_id', $userIds)
                ->whereBetween('checkin_date', [$monthFromDate, $today->toDateString()])
                ->whereNull('deleted_at')
                ->selectRaw("user_id, COUNT(*) as total, COUNT(DISTINCT {$uniqueVisitColumn}) as unique_total")
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

            $rows = $users->map(function ($user) use ($primaryTargets, $primaryAchievements, $periodMonths, $currentYm, $distributorCounts, $periodOrderStats, $todaySales, $customerCounts, $workingDays, $workingDaysTotal, $visitStats) {
                $userTargets = $primaryTargets[$user->id] ?? [];
                $userAchievements = $primaryAchievements[$user->id] ?? [];
                $target = (float) array_sum(array_intersect_key($userTargets, $periodMonths));
                $achievement = (float) array_sum(array_intersect_key($userAchievements, $periodMonths));
                $targetMtd = (float) ($userTargets[$currentYm] ?? 0);
                $achievementMtd = (float) ($userAchievements[$currentYm] ?? 0);
                $periodOrder = $periodOrderStats->get($user->id);
                $visits = $visitStats->get($user->id);

                return [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                    'reporting_head' => optional($user->reportinginfo)->name ?? '—',
                    'branch' => optional($user->getbranch)->branch_name ?? 'Unassigned',
                    'designation' => optional($user->getdesignation)->designation_name ?? '—',
                    'working_days' => (int) ($workingDays[$user->id] ?? 0),
                    'total_working_days' => $workingDaysTotal,
                    'total_orders' => (int) optional($periodOrder)->total_orders,
                    'total_customers' => (int) ($customerCounts[$user->id] ?? 0),
                    'total_distributors' => (int) ($distributorCounts[$user->id] ?? 0),
                    // primary target / achievement of the selected period (MTD or YTD), in rupees
                    'target' => $target,
                    'achievement' => $achievement,
                    'achievement_percentage' => $target > 0
                        ? round(($achievement / $target) * 100, 2)
                        : 0,
                    // primary target / achievement of the current month
                    'target_mtd' => $targetMtd,
                    'achievement_mtd' => $achievementMtd,
                    'achievement_percentage_mtd' => $targetMtd > 0
                        ? round(($achievementMtd / $targetMtd) * 100, 2)
                        : 0,
                    'today_sales_value' => (float) ($todaySales[$user->id] ?? 0),
                    'mtd_visits' => (int) optional($visits)->total,
                    'mtd_unique_visits' => (int) optional($visits)->unique_total,
                ];
            })->values();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'period' => $period,
                    'from_date' => $fromDate->toDateString(),
                    'to_date' => $today->toDateString(),
                    'month' => $today->format('M'),
                    'year' => (int) $today->year,
                    'rows' => $rows,
                    'filters' => [
                        'users' => $userOptions,
                        'branches' => $branchOptions,
                        'designations' => $designationOptions,
                    ],
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    /**
     * Home card "MTD Target Vs Achievement" (primary) of the logged-in user and the user's team:
     * SAP primary sales of the distributors assigned to them against their primary target of this month.
     */
    public function primaryTargetAchievement(Request $request)
    {
        try {
            $today = Carbon::today();
            $monthStart = $today->copy()->startOfMonth()->toDateString();
            $scopeIds = array_values(array_unique(array_map('intval', getUsersReportingToAuth($request->user()->id))));
            $service = new TargetAchievementService;
            $codes = $service->primaryCodesForUsers($scopeIds);

            $mtd = (object) ['qty' => 0, 'value' => 0, 'customers' => 0];
            $todayStats = (object) ['qty' => 0, 'value' => 0];
            if (!empty($codes) && \Schema::hasTable('sap_primary_sales')) {
                $base = DB::table('sap_primary_sales')
                    ->whereIn(DB::raw(TargetAchievementService::normCodeSql('bill_to_code')), $codes)
                    ->whereBetween('posting_date', [$monthStart, $today->toDateString()]);
                $mtd = (clone $base)
                    ->selectRaw('COALESCE(SUM(quantity), 0) as qty, COALESCE(SUM(value_after_discount), 0) as value, COUNT(DISTINCT bill_to_code) as customers')
                    ->first();
                $todayStats = (clone $base)
                    ->whereDate('posting_date', $today->toDateString())
                    ->selectRaw('COALESCE(SUM(quantity), 0) as qty, COALESCE(SUM(value_after_discount), 0) as value')
                    ->first();
            }

            $target = (float) ($this->teamTargetsByMonth($scopeIds, 'primary', [
                $today->format('Y-m') => [$today->format('M'), (int) $today->year],
            ])[$today->format('Y-m')] ?? 0);
            $achieved = (float) $mtd->value;

            return response()->json([
                'status' => 'success',
                'data' => [
                    'month' => $today->format('M'),
                    'year' => (int) $today->year,
                    'unique_customers' => (int) $mtd->customers,
                    'achieved_value' => $achieved,
                    'target_value' => $target,
                    'achievement_percentage' => $target > 0 ? round(($achieved / $target) * 100, 2) : 0,
                    'today_quantity' => (float) $todayStats->qty,
                    'today_value' => (float) $todayStats->value,
                    'mtd_quantity' => (float) $mtd->qty,
                    'mtd_value' => $achieved,
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    /**
     * Home card "Top 5 Customers" of the logged-in user and the user's team, by sales value of the period.
     *   primary   = distributors (master_distributors.sales_executive_id) by SAP primary sales
     *   secondary = secondary customers (secondary_customers.employee_id) by orders (grand_total)
     * reporting_by = the users the customer is assigned to.
     */
    public function topCustomers(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'nullable|in:primary,secondary',
                'period' => 'nullable|in:MTD,YTD,mtd,ytd',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' => $validator->errors()], $this->badrequest);
            }

            $type = $request->input('type', 'primary');
            $period = strtoupper($request->input('period', 'YTD'));
            $today = Carbon::today();
            if ($period === 'MTD') {
                $fromDate = $today->copy()->startOfMonth();
            } else {
                $period = 'YTD';
                $fromDate = Carbon::create($today->month >= 4 ? $today->year : $today->year - 1, 4, 1);
            }
            $scopeIds = array_values(array_unique(array_map('intval', getUsersReportingToAuth($request->user()->id))));

            $rows = $type === 'secondary'
                ? $this->topSecondaryCustomers($scopeIds, $fromDate, $today)
                : $this->topPrimaryCustomers($scopeIds, $fromDate, $today);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'type' => $type,
                    'period' => $period,
                    'from_date' => $fromDate->toDateString(),
                    'to_date' => $today->toDateString(),
                    'rows' => $rows,
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    private function topPrimaryCustomers(array $scopeIds, Carbon $fromDate, Carbon $toDate, int $limit = 5): array
    {
        $service = new TargetAchievementService;
        $executives = $service->primaryExecutivesByCode();
        $codes = $service->primaryCodesForUsers($scopeIds);
        if (empty($codes) || !\Schema::hasTable('sap_primary_sales')) {
            return [];
        }

        $codeSql = TargetAchievementService::normCodeSql('bill_to_code');
        $top = DB::table('sap_primary_sales')
            ->whereIn(DB::raw($codeSql), $codes)
            ->whereBetween('posting_date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->groupBy(DB::raw($codeSql))
            ->selectRaw("{$codeSql} as code, MAX(bill_to_code) as bill_to_code, MAX(bill_to_name) as name, MAX(city) as city,
                SUM(value_after_discount) as value, SUM(quantity) as quantity")
            ->orderByDesc('value')
            ->limit($limit)
            ->get();

        // distributor name from the master when available
        $masterNames = \Schema::hasTable('master_distributors')
            ? DB::table('master_distributors')
                ->whereIn(DB::raw(TargetAchievementService::normCodeSql('distributor_code')), $top->pluck('code')->all())
                ->selectRaw(TargetAchievementService::normCodeSql('distributor_code') . " as code, MAX(COALESCE(NULLIF(trade_name, ''), legal_name)) as name")
                ->groupBy(DB::raw(TargetAchievementService::normCodeSql('distributor_code')))
                ->pluck('name', 'code')
            : collect();
        $userNames = $this->userNames($top->flatMap(fn ($row) => array_keys($executives[$row->code] ?? []))->all());

        return $top->map(fn ($row) => [
            'id' => (string) $row->bill_to_code,
            'name' => $masterNames[$row->code] ?? $row->name ?? (string) $row->bill_to_code,
            'subtitle' => trim(implode(' · ', array_filter([(string) $row->bill_to_code, (string) $row->city]))),
            'reporting_by' => $this->namesOf(array_keys($executives[$row->code] ?? []), $userNames),
            'value' => (float) $row->value,
            'quantity' => (float) $row->quantity,
        ])->values()->all();
    }

    private function topSecondaryCustomers(array $scopeIds, Carbon $fromDate, Carbon $toDate, int $limit = 5): array
    {
        if (empty($scopeIds)) {
            return [];
        }
        $scope = array_flip($scopeIds);
        $assignedTo = fn ($employeeIds) => array_values(array_filter(
            array_map('intval', explode(',', str_replace(' ', '', (string) $employeeIds))),
            fn ($id) => $id > 0
        ));

        // sales per buyer of the period, then only the customers assigned to the user / team
        $top = DB::table('orders as o')
            ->join('secondary_customers as sc', 'sc.id', '=', 'o.buyer_id')
            ->whereBetween('o.order_date', [$fromDate->toDateString(), $toDate->toDateString() . ' 23:59:59'])
            ->whereNull('o.deleted_at')
            ->groupBy('o.buyer_id', 'sc.shop_name', 'sc.owner_name', 'sc.type', 'sc.employee_id')
            ->selectRaw('o.buyer_id, sc.shop_name, sc.owner_name, sc.type, sc.employee_id, SUM(o.grand_total) as value, COUNT(*) as orders')
            ->orderByDesc('value')
            ->get()
            ->filter(fn ($row) => array_intersect_key(array_flip($assignedTo($row->employee_id)), $scope))
            ->take($limit)
            ->values();

        $userNames = $this->userNames($top->flatMap(fn ($row) => $assignedTo($row->employee_id))->all());

        return $top->map(fn ($row) => [
            'id' => (string) $row->buyer_id,
            'name' => trim((string) ($row->shop_name ?: $row->owner_name)) ?: ('Customer #' . $row->buyer_id),
            'subtitle' => ucwords(strtolower((string) $row->type)),
            'reporting_by' => $this->namesOf($assignedTo($row->employee_id), $userNames),
            'value' => (float) $row->value,
            'orders' => (int) $row->orders,
        ])->all();
    }

    private function userNames(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        return empty($ids) ? collect() : DB::table('users')->whereIn('id', $ids)->pluck('name', 'id');
    }

    private function namesOf(array $ids, $userNames): string
    {
        return collect($ids)->map(fn ($id) => $userNames[(int) $id] ?? null)->filter()->unique()
            ->map(fn ($name) => ucwords(strtolower(trim($name))))->implode(', ');
    }

    /**
     * Home chart "Sales vs target" (YTD, month-wise) of the logged-in user and the user's team.
     *   primary   = SAP primary sales (value after discount) of the distributors assigned to the team
     *   secondary = orders created by the team, less 35 % (same rule as the user target report)
     * Target = salestargetusers of that type (top-most target holders of the team, see teamTargetsByMonth).
     */
    public function salesVsTarget(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'nullable|in:primary,secondary',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' => $validator->errors()], $this->badrequest);
            }

            $type = $request->input('type', 'primary');
            $today = Carbon::today();
            $fromDate = Carbon::create($today->month >= 4 ? $today->year : $today->year - 1, 4, 1);
            $months = [];
            for ($month = $fromDate->copy(); $month->lte($today); $month->addMonth()) {
                $months[$month->format('Y-m')] = [$month->format('M'), (int) $month->format('Y')];
            }
            $scopeIds = array_values(array_unique(array_map('intval', getUsersReportingToAuth($request->user()->id))));
            $service = new TargetAchievementService;

            $achievements = array_fill_keys(array_keys($months), 0.0);
            if ($type === 'secondary') {
                foreach ($service->secondaryByUserMonth($scopeIds, $fromDate->toDateString(), $today->toDateString()) as $userMonths) {
                    foreach ($userMonths as $ym => $value) {
                        if (array_key_exists($ym, $achievements)) {
                            $achievements[$ym] += $value;
                        }
                    }
                }
                $achievements = array_map(fn ($value) => TargetAchievementService::secondaryValue($value), $achievements);
            } else {
                $codes = $service->primaryCodesForUsers($scopeIds);
                if (!empty($codes) && \Schema::hasTable('sap_primary_sales')) {
                    DB::table('sap_primary_sales')
                        ->whereIn(DB::raw(TargetAchievementService::normCodeSql('bill_to_code')), $codes)
                        ->whereBetween('posting_date', [$fromDate->toDateString(), $today->toDateString()])
                        ->groupBy('ym')
                        ->selectRaw("DATE_FORMAT(posting_date, '%Y-%m') as ym, SUM(value_after_discount) as total")
                        ->pluck('total', 'ym')
                        ->each(function ($total, $ym) use (&$achievements) {
                            if (array_key_exists($ym, $achievements)) {
                                $achievements[$ym] = (float) $total;
                            }
                        });
                }
            }
            $targets = $this->teamTargetsByMonth($scopeIds, $type, $months);

            $rows = collect($months)->map(fn ($month, $ym) => [
                'label' => $month[0] . ' ' . substr((string) $month[1], -2),
                'achievement' => round($achievements[$ym] ?? 0, 2),
                'target' => round($targets[$ym] ?? 0, 2),
                'percentage' => ($targets[$ym] ?? 0) > 0 ? round(($achievements[$ym] / $targets[$ym]) * 100, 2) : null,
            ])->values();
            $totalTarget = (float) $rows->sum('target');
            $totalAchievement = (float) $rows->sum('achievement');

            return response()->json([
                'status' => 'success',
                'data' => [
                    'type' => $type,
                    'period' => 'YTD',
                    'period_label' => 'YTD ' . $fromDate->format('M Y') . ' - ' . $today->format('M Y'),
                    'total_target' => $totalTarget,
                    'total_achievement' => $totalAchievement,
                    'achievement_percentage' => $totalTarget > 0 ? round(($totalAchievement / $totalTarget) * 100, 2) : 0,
                    'months' => $rows,
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    /**
     * Team target (rupees) per month: ['Y-m' => amount] for the given months ['Y-m' => [month name, year]].
     * A manager's target already covers the team below, so in each month only the top-most target holders
     * are added (a user is skipped when anyone above in the team has a target that month).
     * Secondary also takes old rows without a type.
     */
    private function teamTargetsByMonth(array $scopeIds, string $type, array $months): array
    {
        $result = array_fill_keys(array_keys($months), 0.0);
        if (empty($scopeIds) || empty($months) || !\Schema::hasTable('salestargetusers')) {
            return $result;
        }
        $rows = DB::table('salestargetusers')
            ->whereIn('user_id', $scopeIds)
            ->where(function ($query) use ($type) {
                $query->whereRaw('LOWER(TRIM(type)) = ?', [$type]);
                if ($type === 'secondary') {
                    $query->orWhereNull('type')->orWhere('type', '');
                }
            })
            ->where(function ($query) use ($months) {
                foreach (collect($months)->groupBy(1) as $year => $items) {
                    $query->orWhere(fn ($q) => $q->where('year', $year)->whereIn('month', $items->pluck(0)->all()));
                }
            })
            ->groupBy('user_id', 'month', 'year')
            ->selectRaw('user_id, month, year, SUM(target) as total')
            ->get();
        if ($rows->isEmpty()) {
            return $result;
        }

        // ['Y-m' => [user_id => lakh]]
        $byMonth = [];
        foreach ($rows as $row) {
            $ym = Carbon::parse('1 ' . trim((string) $row->month) . ' ' . (int) $row->year)->format('Y-m');
            $byMonth[$ym][(int) $row->user_id] = ($byMonth[$ym][(int) $row->user_id] ?? 0) + (float) $row->total;
        }

        $parents = DB::table('users')->whereNotNull('reportingid')->pluck('reportingid', 'id');
        foreach ($byMonth as $ym => $targets) {
            if (!array_key_exists($ym, $result)) {
                continue;
            }
            foreach ($targets as $userId => $amount) {
                $seen = [$userId => true];
                $parent = (int) ($parents[$userId] ?? 0);
                $covered = false;
                while ($parent > 0 && !isset($seen[$parent])) {
                    if (isset($targets[$parent])) {
                        $covered = true;
                        break;
                    }
                    $seen[$parent] = true;
                    $parent = (int) ($parents[$parent] ?? 0);
                }
                if (!$covered) {
                    $result[$ym] += $amount * 100000;
                }
            }
        }

        return $result;
    }

    public function promotionalPerformance(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'period' => 'nullable|in:TODAY,MTD,YTD,today,mtd,ytd',
                'branch_id' => 'nullable|integer',
                'user_id' => 'nullable|integer',
                'type' => 'nullable|in:tent_meet,van_activity,mechanic_meet,retailer_meet',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors(),
                ], $this->badrequest);
            }

            $period = strtoupper($request->input('period', 'TODAY'));
            $today = Carbon::today();
            if ($period === 'YTD') {
                $financialYearStart = $today->month >= 4 ? $today->year : $today->year - 1;
                $fromDate = Carbon::create($financialYearStart, 4, 1)->startOfDay();
            } elseif ($period === 'MTD') {
                $fromDate = $today->copy()->startOfMonth()->startOfDay();
            } else {
                $period = 'TODAY';
                $fromDate = $today->copy()->startOfDay();
            }

            $activityTypes = [
                'tent_meet' => 'Tent Meet',
                'van_activity' => 'Van Activity',
                'mechanic_meet' => 'Mechanic Meet',
                'retailer_meet' => 'Retailer Meet',
            ];
            $reportingUserIds = getUsersReportingToAuth($request->user()->id);
            $baseUsers = User::with('getbranch:id,branch_name')
                ->whereIn('id', $reportingUserIds)
                ->where('active', 'Y')
                ->orderBy('branch_id')
                ->orderBy('name');

            $filterUsers = (clone $baseUsers)->get();
            $userOptions = $filterUsers->map(fn ($user) => [
                'id' => (int) $user->id,
                'name' => $user->name,
            ])->values();
            $branchOptions = $filterUsers
                ->filter(fn ($user) => !empty($user->getbranch))
                ->map(fn ($user) => [
                    'id' => (int) $user->getbranch->id,
                    'name' => $user->getbranch->branch_name,
                ])
                ->unique('id')
                ->values();

            if ($request->filled('branch_id')) {
                $baseUsers->where('branch_id', $request->integer('branch_id'));
            }
            if ($request->filled('user_id')) {
                $baseUsers->where('id', $request->integer('user_id'));
            }

            $users = $baseUsers->get();
            $userIds = $users->pluck('id');
            $activities = DB::table('promotional_activities')
                ->whereIn('created_by', $userIds)
                ->whereBetween('activity_date', [$fromDate->toDateString(), $today->toDateString()]);

            if ($request->filled('type')) {
                $activities->where('activity_type', $activityTypes[$request->input('type')]);
            }

            $activityCounts = $activities
                ->selectRaw('created_by, activity_type, COUNT(*) as total')
                ->groupBy('created_by', 'activity_type')
                ->get()
                ->groupBy('created_by');

            $rows = $users->map(function ($user) use ($activityCounts, $activityTypes) {
                $userCounts = $activityCounts->get($user->id, collect());
                $counts = [];
                foreach ($activityTypes as $key => $label) {
                    $counts[$key] = (int) optional($userCounts->firstWhere('activity_type', $label))->total;
                }

                return [
                    'id' => (int) $user->id,
                    'employee' => $user->name,
                    'branch_id' => $user->getbranch ? (int) $user->getbranch->id : null,
                    'branch' => optional($user->getbranch)->branch_name ?? 'Unassigned',
                    'tent_meet' => $counts['tent_meet'],
                    'van_activity' => $counts['van_activity'],
                    'mechanic_meet' => $counts['mechanic_meet'],
                    'retailer_meet' => $counts['retailer_meet'],
                    'total' => array_sum($counts),
                ];
            })->values();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'period' => $period,
                    'from_date' => $fromDate->toDateString(),
                    'to_date' => $today->toDateString(),
                    'rows' => $rows,
                    'filters' => [
                        'users' => $userOptions,
                        'branches' => $branchOptions,
                        'types' => collect($activityTypes)->map(fn ($label, $key) => [
                            'id' => $key,
                            'name' => $label,
                        ])->values(),
                    ],
                ],
            ], $this->successStatus);
        } catch (\Throwable $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $this->internalError);
        }
    }

    public function getKyc(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:customers,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $customer = Customers::with('customerdocuments')->with('customerdetails')->find($request->id);

            $data['aadhar']['number'] = $customer->customerdetails ? $customer->customerdetails->aadhar_no : '';
            $data['aadhar']['front_image'] = !empty($customer['customerdocuments']->where('document_name', 'aadhar')->pluck('file_path')->first()) ? asset('uploads/' . $customer['customerdocuments']->where('document_name', 'aadhar')->pluck('file_path')->first()) : url('/') . '/' . asset('assets/img/placeholder.jpg');
            $data['aadhar']['back_image'] = !empty($customer['customerdocuments']->where('document_name', 'aadharback')->pluck('file_path')->first()) ? asset('uploads/' . $customer['customerdocuments']->where('document_name', 'aadharback')->pluck('file_path')->first()) : url('/') . '/' . asset('assets/img/placeholder.jpg');
            $data['aadhar']['status'] = $customer->customerdetails ? $customer->customerdetails->aadhar_no_status : 0;

            $data['pan']['number'] = $customer->customerdetails ? $customer->customerdetails->pan_no : '';
            $data['pan']['image'] = !empty($customer['customerdocuments']->where('document_name', 'pan')->pluck('file_path')->first()) ? asset('uploads/' . $customer['customerdocuments']->where('document_name', 'pan')->pluck('file_path')->first()) : url('/') . '/' . asset('assets/img/placeholder.jpg');
            $data['pan']['status'] = $customer->customerdetails ? $customer->customerdetails->pan_no_status : 0;

            $data['bank_details']['account_holder'] = $customer->customerdetails ? $customer->customerdetails->account_holder : '';
            $data['bank_details']['account_number'] = $customer->customerdetails ? $customer->customerdetails->account_number : '';
            $data['bank_details']['bank_name'] = $customer->customerdetails ? $customer->customerdetails->bank_name : '';
            $data['bank_details']['ifsc_code'] = $customer->customerdetails ? $customer->customerdetails->ifsc_code : '';
            $data['bank_details']['passbook_image'] = !empty($customer['customerdocuments']->where('document_name', 'bankpass')->pluck('file_path')->first()) ? asset('uploads/' . $customer['customerdocuments']->where('document_name', 'bankpass')->pluck('file_path')->first()) : url('/') . '/' . asset('assets/img/placeholder.jpg');
            $data['bank_details']['status'] = $customer->customerdetails ? $customer->customerdetails->bank_status : 0;

            $data['gstin']['number'] = $customer->customerdetails ? $customer->customerdetails->gstin_no : '';
            $data['gstin']['image'] = !empty($customer['customerdocuments']->where('document_name', 'gstin')->pluck('file_path')->first()) ? asset('uploads/' . $customer['customerdocuments']->where('document_name', 'gstin')->pluck('file_path')->first()) : url('/') . '/' . asset('assets/img/placeholder.jpg');
            $data['gstin']['status'] = $customer->customerdetails ? $customer->customerdetails->gstin_no_status : 0;

            return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function addKyc(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:customers,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $customer = Customers::with('customerdocuments', 'customerdetails')->find($request->id);
            $id = $request->id;
            $docimages = collect([]);
            if ($request->file('imggstin')) {
                $path = 'customers';
                $image = $request->file('imggstin');
                $filename = 'gstin_' . $id;
                unset($request['imggstin']);
                $docimages->push([
                    'active'        => 'Y',
                    'file_path'     => fileupload($image, $path, $filename),
                    'document_name' =>  'gstin',
                ]);
                CustomerDetails::where('customer_id', $request->id)->update(['gstin_no_status' => '0']);
            }
            if ($request->file('imgpan')) {
                $path = 'customers';
                $image = $request->file('imgpan');
                $filename = 'pan_' . $id;
                unset($request['imgpan']);
                $docimages->push([
                    'active'        => 'Y',
                    'file_path'     => fileupload($image, $path, $filename),
                    'document_name' =>  'pan',
                ]);
                CustomerDetails::where('customer_id', $request->id)->update(['pan_no_status' => '0']);
            }
            if ($request->file('imgaadhar')) {
                $path = 'customers';
                $image = $request->file('imgaadhar');
                $filename = 'aadhar_' . $id;
                unset($request['image']);
                $docimages->push([
                    'active'        => 'Y',
                    'file_path'     => fileupload($image, $path, $filename),
                    'document_name' =>  'aadhar',
                ]);
                CustomerDetails::where('customer_id', $request->id)->update(['aadhar_no_status' => '0']);
            }
            if ($request->file('imgaadharback')) {
                $path = 'customers';
                $image = $request->file('imgaadharback');
                $filename = 'aadharback_' . $id;
                unset($request['image']);
                $docimages->push([
                    'active'        => 'Y',
                    'file_path'     => fileupload($image, $path, $filename),
                    'document_name' =>  'aadharback',
                ]);
                CustomerDetails::where('customer_id', $request->id)->update(['aadhar_no_status' => '0']);
            }
            if ($request->file('imgbankpass')) {
                $path = 'customers';
                $image = $request->file('imgbankpass');
                $filename = 'bankpass_' . $id;
                unset($request['image']);
                $docimages->push([
                    'active'        => 'Y',
                    'file_path'     => fileupload($image, $path, $filename),
                    'document_name' =>  'bankpass',
                ]);
                CustomerDetails::where('customer_id', $request->id)->update(['bank_status' => '0']);
            }

            foreach ($docimages as $docimage) {
                $existingAttachment = Attachment::where('document_name', $docimage['document_name'])
                    ->where('customer_id', $request->id)
                    ->first();

                if ($existingAttachment) {
                    $existingAttachment->update($docimage);
                } else {
                    Attachment::create(array_merge($docimage, ['customer_id' => $id]));
                }
            }
            $request['customer_id'] = $request->id;
            $customerdetails = new CustomerDetails();
            $customerdetails->save_data($request);
            $noti_data = [
                'fcm_token' =>  trim($customer->customerdetails->fcm_token),
                'title' => 'KYC Sent for verification 🧐',
                'msg' => $customer->first_name . ' your KYC details have sent for verification in Silver Saarthi.',
            ];
            $send_notification = SendNotifications::send($noti_data);
            return response(['status' => 'success', 'message' => 'Data save successfully.', 'data' => $customerdetails, 'push_notification' => $send_notification], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function updateprofile(Request $request)
    {

        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:customers,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $customer = Customers::with('customeraddress', 'customerdetails')->find($request->id);
            if ($request->file('image')) {
                $path = 'customers';
                $image = $request->file('image');
                $filename = 'shop_' . $request->id;
                unset($request['image']);
                $request['profile_image'] = fileupload($image, $path, $filename);
            }
            if ($request->file('profileImage')) {
                $path = 'customers';
                $image = $request->file('profileImage');
                $filename = 'profile_' . $request->id;
                unset($request['image']);
                $request['shop_image'] = fileupload($image, $path, $filename);
            }
            $request['customer_id'] = $request->id;
            $response = $customer->update_data($request);
            if ($response['status'] == 'success') {
                $pincodes = Pincode::with('cityname', 'cityname.districtname')->where('pincode', '=', $request['zipcode'])->first();
                $request['state_id'] = !empty($pincodes['cityname']['districtname']['state_id']) ? $pincodes['cityname']['districtname']['state_id'] : $request['state_id'];
                $request['district_id'] = !empty($pincodes['cityname']['district_id']) ? $pincodes['cityname']['district_id'] : $request['district_id'];
                $request['city_id'] = !empty($pincodes['city_id']) ? $pincodes['city_id'] : $request['city_id'];
                $request['zipcode'] = !empty($request['pincode_id']) ? $request['pincode_id'] : $request['zipcode'];
                $request['pincode_id'] = !empty($pincodes['id']) ? $pincodes['id'] : $request['pincode_id'];

                $request['country_id'] = !empty($request['country_id']) ? $request['country_id'] : State::where('id', $request['state_id'])->pluck('country_id')->first();
                $request['landmark'] = !empty($request['landmark']) ? $request['landmark'] : '';
                Address::updateOrCreate(['customer_id' => $request->id], [
                    'active'    => 'Y',
                    'customer_id'   =>  $request['customer_id'],
                    'address1' => !empty($request['address1']) ? $request['address1'] : '',
                    'address2' => !empty($request['address2']) ? $request['address2'] : '',
                    'landmark' => !empty($request['landmark']) ? $request['landmark'] : '',
                    'locality' => !empty($request['locality']) ? $request['locality'] : $request['landmark'],
                    'country_id' => !empty($request['country_id']) ? $request['country_id'] : null,
                    'state_id' => !empty($request['state_id']) ? $request['state_id'] : null,
                    'district_id' => !empty($request['district_id']) ? $request['district_id'] : null,
                    'city_id' => !empty($request['city_id']) ? $request['city_id'] : null,
                    'pincode_id' => !empty($request['pincode_id']) ? $request['pincode_id'] : null,
                    'zipcode' => !empty($request['zipcode']) ? $request['zipcode'] : '',
                    'created_by' => !empty($request['created_by']) ? $request['created_by'] : 0,
                    'created_at' => getcurentDateTime(),
                    'updated_at' => getcurentDateTime()
                ]);
                if (!empty($request['parent_id'])) {
                    ParentDetail::where('customer_id', $request['id'])->delete();
                    foreach ($request['parent_id'] as $key => $rows) {
                        $parentDetail = ParentDetail::create(
                            [
                                'customer_id' => $request['id'],
                                'parent_id' => $rows,
                            ]
                        );
                    }
                }
                $customer_updated = Customers::with('customeraddress', 'getparentdetail', 'customerdetails')->find($request->id);
                $profile_image = $customer_updated->shop_image;
                $customer_updated->shop_image = $customer_updated->profile_image;
                $customer_updated->profile_image = $profile_image;
                return response(['status' => 'success', 'message' => 'Data Update successfully.', 'data' => $customer_updated], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getsettings()
    {
        try {
            $data = LoyaltyAppSetting::with('media')->first();
            return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getpoints(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:customers,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $thistorys = TransactionHistory::where('customer_id', $request->id)->get();
            $data['total_points'] = (int)TransactionHistory::where('customer_id', $request->id)->sum('point') ?? 0;
            $data['active_points'] = TransactionHistory::where('customer_id', $request->id)->where('status', '1')->sum('point') ?? 0;
            $data['provision_points'] = TransactionHistory::where('customer_id', $request->id)->where('status', '0')->sum('point') ?? 0;
            $data['active_points'] = 0;
            $data['provision_points'] = 0;
            foreach ($thistorys as $thistory) {
                if ($thistory->status == '1') {
                    $data['active_points'] += $thistory->point;
                } else {
                    $data['active_points'] += $thistory->active_point;
                    $data['provision_points'] += $thistory->provision_point;
                }
            }
            $data['total_redemption'] = Redemption::where('customer_id', $request->id)->whereNot('status', '2')->sum('redeem_amount') ?? 0;
            $data['total_rejected'] = Redemption::where('customer_id', $request->id)->where('status', '2')->sum('redeem_amount') ?? 0;
            $data['total_balance'] = (int)$data['active_points'] - (int)$data['total_redemption'];
            return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function pendingCounts(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:users,id',
            ]);
            if ($validator->fails()) {
                return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
            }
            $userids = getUsersReportingToAuth($request->id);
            $data['pending_attendance'] = Attendance::where('user_id', $request->id)->where('attendance_status', '0')->count();
            $data['pending_tour_plan'] = TourProgramme::where('userid', $request->id)->where('status', '0')->count();
            $data['pending_expense'] = Expenses::where('user_id', $request->id)->where('checker_status', '0')->count();
            $data['pending_all_expense'] = Expenses::whereNot('user_id', $request->id)->whereIn('user_id', $userids)->where('checker_status', '0')->count();
            // dd($data['pending_all_expense']);
            $data['pending_order_discount'] = Order::where('created_by', $request->id)->where('cluster_discount', '!=', NULL)->where('discount_status', '0')->count();
            $data['pending_orders'] = Order::where('status_id', NULL)->count();
            $data['pending_appointment'] = DealerAppointment::where('approval_status', '0')->count();

            return response(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }

    public function getUserDashboardData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
        }
        $slected_user = User::find($request->user_id);
        $login_user = $request->user();
        $todayDate = Carbon::today()->toDateString();
        $todayBeatSchedule = BeatSchedule::where('user_id', $login_user['id'])->where('beat_date', $todayDate)->get();
        $beatUser = BeatUser::where('user_id', $login_user['id'])->get();

        $user_ids = getUsersReportingToAuth($request->user_id);

        $month = Carbon::now()->format('M');
        $year = Carbon::now()->format('Y');

        if ($request->start_date && !empty($request->start_date) && $request->end_date && !empty($request->end_date)) {
            $startOfWeek = $request->start_date;
            $endOfWeek = $request->end_date;
        } else {
            $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
            $endOfWeek = Carbon::now()->endOfWeek()->toDateString();
        }

        if ($request->division_id && !empty($request->division_id)) {
            $user_ids = User::where('division_id', $request->division_id)->pluck('id');
        }

        $query = SalesTargetUsers::with('user');
        if (!$slected_user->hasRole('superadmin') && !$slected_user->hasRole('Admin')) {
            $query->whereIn('user_id', $user_ids);
        }

        if ($request->branch_id && !empty($request->branch_id)) {
            $query->where(['branch_id' => $request->branch_id]);
        }


        if ($request->tamonth && !empty($request->tamonth) && count($request->tamonth) > 0) {
            $query->where('year', $request->tayear)->whereIn('month', $request->tamonth);
        } elseif ($request->tayear && !empty($request->tayear)) {
            $query->where(['year' => $request->tayear]);
        } else {
            $query->where(['month' => $month, 'year' => $year]);
        }
        
        $total_data = $query->get();
        $target = 0;
        $achievement = 0;
        foreach ($total_data as $key => $value) {
            if ($value->user_id == $request->user_id) {
                $target += $value->target;
                $achievement += $value->achievement;
            } else if ($value->type == 'primary') {
                $target += $value->target;
                $achievement += $value->achievement;
            }
        }
        $order_value = Order::whereBetween('order_date', [$startOfWeek, $endOfWeek])->whereIn('created_by', $user_ids)->sum('sub_total');
        $order_ids = Order::whereBetween('order_date', [$startOfWeek, $endOfWeek])->whereIn('created_by', $user_ids)->pluck('id');
        $order_qty = OrderDetails::whereIn('order_id', $order_ids)->sum('quantity');
        $customer_visit = CheckIn::whereBetween('checkin_date', [$startOfWeek, $endOfWeek])->whereIn('user_id', $user_ids)->count();
        if ($target > 0) {
            $data['target'] = (string)$target;
            if ($achievement < 1) {
                $all_emp_codes = User::whereIn('id', $user_ids)->pluck('employee_codes');
                if ($request->tamonth && !empty($request->tamonth) && count($request->tamonth) > 0) {
                    $monthNumbers = array_map(function ($month) {
                        return Carbon::parse($month)->month;
                    }, $request->tamonth);

                    $firstMonthNumber = min($monthNumbers);
                    $lastMonthNumber = max($monthNumbers);

                    $firstDate = Carbon::createFromDate($request->tayear, $firstMonthNumber, 1)->startOfMonth();
                    $lastDate = Carbon::createFromDate($request->tayear, $lastMonthNumber, 1)->endOfMonth();

                    $firstDateFormatted = $firstDate->toDateString();
                    $lastDateFormatted = $lastDate->toDateString();

                    $achievement = SapPrimarySale::dashboardQuery()->whereIn('emp_code', $all_emp_codes)->where('invoice_date', '>=', $firstDateFormatted)->where('invoice_date', '<=', $lastDateFormatted);

                    if ($request->branch_id && !empty($request->branch_id)) {
                        $selected_branch = Branch::find($request->branch_id);
                        $achievement->where(['final_branch' => $selected_branch->branch_name]);
                    }
                    $achievement = $achievement->sum('net_amount');
                    if ($achievement > 0) {
                        $achievement = number_format(($achievement / 100000), 2, '.', '');
                        $data['achievement'] = $achievement;
                    } else {
                        $data['achievement'] = "0";
                    }
                } elseif ($request->tayear && !empty($request->tayear)) {
                    $firstDate = Carbon::createFromDate($request->tayear, 1, 1)->startOfYear();

                    $lastDate = Carbon::createFromDate($request->tayear, 12, 31)->endOfYear();

                    $firstDateFormatted = $firstDate->toDateString();
                    $lastDateFormatted = $lastDate->toDateString();
                    $achievement = SapPrimarySale::dashboardQuery()->whereIn('emp_code', $all_emp_codes)->where('invoice_date', '>=', $firstDateFormatted)->where('invoice_date', '<=', $lastDateFormatted);
                    if ($request->branch_id && !empty($request->branch_id)) {
                        $selected_branch = Branch::find($request->branch_id);
                        $achievement->where(['final_branch' => $selected_branch->branch_name]);
                    }
                    $achievement = $achievement->sum('net_amount');
                    if ($achievement > 0) {
                        $achievement = number_format(($achievement / 100000), 2, '.', '');
                        $data['achievement'] = $achievement;
                    } else {
                        $data['achievement'] = "0";
                    }
                } else {
                    $achievement = SapPrimarySale::dashboardQuery()->where('invoice_date', '>=', date('Y-m') . '-01')
                        ->where('invoice_date', '<=', date('Y-m') . '-31')
                        ->whereIn('emp_code', User::where('sales_type', 'Primary')->pluck('employee_codes'))
                        ->whereIn('emp_code', $all_emp_codes);

                    // SapPrimarySale::dashboardQuery()->whereIn('emp_code', $all_emp_codes)->whereIn('division', ['PUMP', 'MOTOR'])->where('invoice_date', '>=', date('Y-m') . '-01');
                    if ($request->branch_id && !empty($request->branch_id)) {
                        $selected_branch = Branch::find($request->branch_id);
                        $achievement->where(['final_branch' => $selected_branch->branch_name]);
                    }
                    $achievement = $achievement->sum('net_amount');
                    if ($achievement > 0) {
                        $achievement = number_format(($achievement / 100000), 2, '.', '');
                        $data['achievement'] = (string)$achievement;
                    } else {
                        $data['achievement'] = "0";
                    }
                }
            } else {
                $data['achievement'] = $achievement;
            }
            if ($achievement > 0) {
                $data['achiv_per'] = number_format((($achievement / $target) * 100), 2, '.', '');
                $data['target_per'] = number_format((100 - $data['achiv_per']), 2, '.', '');
            } else {
                $data['achiv_per'] = "0";
                $data['target_per'] = "100";
            }
        } else {
            $data['target'] = "";
            $data['achievement'] = "";
            $data['achiv_per'] = "";
            $data['target_per'] = "";
        }
        
        $data['order_value'] = $order_value > 0 ? number_format(($order_value / 100000), 2, '.', '') : "";
        $data['order_qty'] = $order_qty > 0 ? $order_qty : "";
        $data['customer_visit'] = $customer_visit > 0 ? (string)$customer_visit : "";
        $data['todayBeatSchedule'] = count($todayBeatSchedule) > 0 ? true : false;
        $data['beatUser'] = count($beatUser) > 0 ? true : false;

        $branches = Branch::where('active', 'Y')->select('id', 'branch_name')->get();
        $divisions = Division::where('active', 'Y')->select('id', 'division_name')->get();

        return response()->json(['status' => 'success', 'data' => $data, 'Branches' => $branches, 'divisions' => $divisions, 'user_status' => $login_user->active], 200);
    }

    //field connect version
    public function getVersion()
    {
        $fieldConnect = FieldKonnectAppSetting::with('media')->first();
        $appVersion = $fieldConnect?->app_version ?? '';
        $data["app_version"] = $appVersion;
        // app_version remains the Android/legacy value for released clients.
        $data["android_version"] = $appVersion;
        $data["ios_version"] = $fieldConnect?->ios_app_version ?? '';
        $data["media"] = $fieldConnect?->media?->toArray() ?? [];

        return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
    }

    public function getSarthiPoints(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' =>  $validator->errors()], $this->badrequest);
        }

        $thistorys = TransactionHistory::where('customer_id', $request->customer_id)->get();
        $total_points = TransactionHistory::where('customer_id', $request->customer_id)->sum('point') ?? 0;
        $active_points = 0;
        $provision_points = 0;
        foreach ($thistorys as $thistory) {
            if ($thistory->status == '1') {
                $active_points += $thistory->point;
            } else {
                $active_points += $thistory->active_point;
                $provision_points += $thistory->provision_point;
            }
        }
        $total_redemption = Redemption::where('customer_id', $request->customer_id)->whereNot('status', '2')->sum('redeem_amount') ?? 0;
        $total_rejected = Redemption::where('customer_id', $request->customer_id)->where('status', '2')->sum('redeem_amount') ?? 0;
        $total_balance = (int)$active_points - (int)$total_redemption;

        $data = [
            'total_points' => $total_points,
            'active_points' => $active_points,
            'provision_points' => $provision_points,
            'total_redemption' => $total_redemption,
            'total_rejected' => $total_rejected,
            'total_balance' => $total_balance,
        ];

        return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
    }

    public function getUserSataus(Request $request)
    {
        $login_user = $request->user();
        return response()->json(['status' => 'success', 'user_status' => $login_user->active], 200);
    }

    public function getLeaveBalance(Request $request)
    {
        try {
            $user = $request->user();
            $data['leaveBalance'] = $user->leave_balance;
            $last60Days = Carbon::now()->subDays(60);
            $sundayPunchinCount = CompOffLeave::where('comp_off_date', '>=', $last60Days)->where('is_used', false)
                ->where('user_id', $user->id)
                ->sum('balance');
            $data['comb_off'] = $sundayPunchinCount > 0 ? $sundayPunchinCount : '0';
            return response()->json(['status' => 'success', 'message' => 'Data retrieved successfully.', 'data' => $data], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $this->internalError);
        }
    }
}
