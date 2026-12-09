<?php

namespace App\Exports;

use App\Models\Services;
use App\Models\Branch;
use App\Models\PrimarySales;
use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Facades\Auth;
use App\Models\SalesTargetUsers;
use App\Models\SalesTargetCustomers;
use App\Models\User;
use Carbon\Carbon;
use DB;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesTargetDealersExport implements FromCollection, WithHeadings, ShouldAutoSize, WithMapping, WithStyles, WithEvents
{

    private $rowIndex = 3;

    public function __construct($request)
    {
        // dd($request->all()); 
        $this->user_id = $request->input('user');
        $this->month = $request->input('month');
        $this->financial_year = $request->input('financial_year');
        $this->target = $request->input('target');
    }

    public function collection()
    {
        $f_year_array = explode('-', $this->financial_year);
        $month = $this->month;


        $data = SalesTargetCustomers::with(['customer', 'customer.userdetails', 'customer.createdbyname'])->select([
            DB::raw('GROUP_CONCAT(COALESCE(target, 0)) as targets'),
            DB::raw('GROUP_CONCAT(COALESCE(achievement, 0)) as achievements'),
            DB::raw('GROUP_CONCAT(month) as months'),
            DB::raw('GROUP_CONCAT(year) as years'),
            DB::raw('GROUP_CONCAT(COALESCE(achievement_percent, 0)) as achievement_percents'),
            DB::raw('customer_id'),
            DB::raw('MAX(customer_code) as customer_code'),
            DB::raw('MAX(dealer) as dealer'),
            DB::raw('MAX(branch_id) as branch_id'),
            DB::raw('type'),
        ]);

        // Year/month rules use orWhere: keep them in one group so the distributor filter below applies to all rows.
        $data->where(function ($data) use ($f_year_array, $month) {
            if ($this->month == '' && empty($this->month)) {
                $data->where(function ($query) use ($f_year_array) {
                    $query->where('year', '=', $f_year_array[0])
                        ->where('month', '>=', 'Apr');
                })->orWhere(function ($query) use ($f_year_array) {
                    $query->where('year', '=', $f_year_array[1])
                        ->where('month', '<=', 'Mar');
                });
            } else {
                if ($this->month != '' && !empty($this->month)) {
                    if ($this->month == 'Jan' || $this->month == 'Feb' || $this->month == 'Mar') {
                        $data->where(function ($query) use ($f_year_array, $month) {
                            $query->where('year', '=', $f_year_array[1])
                                ->where('month', '=', $month);
                        });
                    } else {
                        $data->where(function ($query) use ($f_year_array, $month) {
                            $query->where('year', '=', $f_year_array[0])
                                ->where('month', '=', $month);
                        });
                    }
                } else {
                    $data->where(function ($query) use ($f_year_array) {
                        $query->where('year', '=', $f_year_array[0])
                            ->where('month', '>=', $this->month);
                    })->orWhere(function ($query) use ($f_year_array) {
                        $query->where('year', '=', $f_year_array[1])
                            ->where('month', '<=', $this->month);
                    });
                }
            }
        });

        if (isDistributorUser()) {
            $data->whereIn('customer_code', authDistributorCodes());
        }

        // code-based targets (distributors not in customers) have no customer_id: group them by code
        $data = $data->groupBy(DB::raw("COALESCE(customer_code, CONCAT('id:', customer_id))"), 'customer_id', 'type')->orderBy('customer_id')->get();

        // dd($data);

        return $data;
    }


    public function headings(): array
    {
        $f_year_array = explode('-', $this->financial_year);

        $startYear = $f_year_array[0];

        $endYear = $f_year_array[1];

        // $headings = ['Dealer id', 'Employee Name', 'Firm Name', 'City', 'Branch', 'Division', 'Sales Type'];
        $headings = ['Customer Code', 'Firm Name', 'City', 'State', 'Employee Name', 'Category'];

        $quarterNames = ['Q1', 'Q2', 'Q3', 'Q4'];

        $quarterIndex = 0;

        for ($year = $startYear; $year <= $endYear; $year++) {

            // if($this->month){
            //     $startMonth = date('m',strtotime($this->month));
            //     $endMonth =date('m',strtotime($this->month));
            // }else{
            //     $startMonth = ($year == $startYear) ? 4 : 1;
            //     $endMonth = ($year == $endYear) ? 3 : 12;
            // }
            $startMonth = ($year == $startYear) ? 4 : 1;
            $endMonth = ($year == $endYear) ? 3 : 12;


            for ($month = $startMonth; $month <= $endMonth; $month++) {

                $formattedMonth = str_pad($month, 2, '0', STR_PAD_LEFT);
                $headings[] = "$formattedMonth/$year";
                $headings[] = "";
                $headings[] = "";

                if ($month == '06' || $month == '09' || $month == '12' || $month == '03') {
                    $headings[] = $quarterNames[$quarterIndex];
                    $quarterIndex++;
                    $headings[] = "";
                    $headings[] = "";
                }
            }
        }

        $headings[] = 'Total';
        $headings[] = '';
        $headings[] = '';

        $sub_headings = ['', '', '', '', '', '', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%', 'Tgt', 'Ach', 'Ach%'];

        $final_heading = [$headings, $sub_headings];

        return $final_heading;
    }


    public function map($data): array
    {
        $response = array();

        $employee_name = PrimarySales::where('customer_id', $data['customer_id'])->orderBy('id', 'desc')->first();
        $sap = $data['customer_code']
            ? DB::table('sap_primary_sales')->where('bill_to_code', $data['customer_code'])->orderByDesc('posting_date')->first(['bill_to_name', 'city', 'customer_state'])
            : null;
        $sapPerson = $data['customer_code']
            ? \App\Models\SapPrimarySale::dashboardQuery()->where('dealer_code', $data['customer_code'])->whereNotNull('sales_person')->value('sales_person')
            : null;

        $response[0] = $data['customer']['userdetails']['getbranch']['branch_name'] ?? (\App\Models\Branch::find($data['branch_id'])->branch_name ?? '-');
        $response[1] = $data['customer']['sap_code'] ?? ($data['customer_code'] ?: '-');
        $response[2] = $data['customer']['name'] ?? ($data['dealer'] ?: ($sap->bill_to_name ?? '-'));
        $response[3] = $this->cityName($data, $sap);
        $response[4] = $this->stateName($data, $sap);
        $response[5] = $this->employeeName($data, $sapPerson, $employee_name->sales_person ?? null);
        $response[6] = $this->masterDistributor($data)->category ?? '-';

        $f_year_array = explode('-', $this->financial_year);

        list($startYear, $endYear) = explode('-', $this->financial_year);
        $lastStartYear = $startYear - 1;
        $lastEndYear = $endYear - 1;
        $ly_start_date = Carbon::createFromFormat('Y-m-d', "$lastStartYear-04-01")->toDateString();
        $ly_end_date = Carbon::createFromFormat('Y-m-d', "$lastEndYear-03-31")->toDateString();
        $cy_start_date = Carbon::createFromFormat('Y-m-d', "$startYear-04-01")->toDateString();
        $cy_end_date = Carbon::createFromFormat('Y-m-d', "$endYear-03-31")->toDateString();

        $customerCreationDate = $data['customer']['creation_date'] ?? null;
        $financialYearStartDate = "01-04-" . trim($f_year_array[0]);
        $financialYearStartTimestamp = strtotime($financialYearStartDate);

        $Cquarter = '-';

        if ($customerCreationDate) {
            $customerCreationTimestamp = strtotime($customerCreationDate);

            if ($customerCreationTimestamp < $financialYearStartTimestamp) {
                $DType = "Old";
            } else {
                $DType = "New";
                $month = (int) date('m', $customerCreationTimestamp);
                if ($month >= 4 && $month <= 6) {
                    $Cquarter = "Q1";
                } elseif ($month >= 7 && $month <= 9) {
                    $Cquarter = "Q2";
                } elseif ($month >= 10 && $month <= 12) {
                    $Cquarter = "Q3";
                } else {
                    $Cquarter = "Q4";
                }
            }
        } else {
            $DType = "-";
        }

        $ly_sales = number_format($this->sale($data, $ly_start_date, $ly_end_date) / 100000, 2, '.', '');
        $pump_sales = number_format((PrimarySales::where('customer_id', $data['customer_id'])->where('division', 'LIKE', '%PUMP%')->where('invoice_date', '>=', $cy_start_date)->where('invoice_date', '<=', $cy_end_date)->sum('net_amount')) / 100000, 2, '.', '');
        $motor_sales = number_format((PrimarySales::where('customer_id', $data['customer_id'])->where('division', 'LIKE', '%MOTOR%')->where('invoice_date', '>=', $cy_start_date)->where('invoice_date', '<=', $cy_end_date)->sum('net_amount')) / 100000, 2, '.', '');

        $data['months'] = explode(',', $data['months']);
        $data['targets'] = explode(',', $data['targets']);
        $data['achievements'] = explode(',', $data['achievements']);
        $data['achievement_percents'] = explode(',', $data['achievement_percents']);


        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);

            if ($month == 'Apr' && $f_year_array[0] == $year[$key]) {
                $response[7] = $data['targets'][$key];
                $firstDate = Carbon::createFromDate($year[$key], 4, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 4, 1)->endOfMonth()->toDateString();
                $response[8] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[8] = $data['achievements'][$key]??'';
                if (isset($response[7]) && isset($response[8]) && !empty($response[8]) && !empty($response[7])) {
                    $achievementPercent = ($response[7] == 0) ? 0 : number_format(($response[8] * 100 / $response[7]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[9] = $achievementPercent;
            } else {
                if (!isset($response[7])) {
                    $response[7] = '';
                }
                if (!isset($response[8])) {
                    $response[8] = '';
                }
                if (!isset($response[9])) {
                    $response[9] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'May' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 5, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 5, 1)->endOfMonth()->toDateString();
                $response[10] = $data['targets'][$key];
                $response[11] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[11] = $data['achievements'][$key]??'';
                if (isset($response[10]) && isset($response[11]) && !empty($response[11]) && !empty($response[10])) {
                    $achievementPercent = ($response[10] == 0) ? 0 : number_format(($response[11] * 100 / $response[10]), 2, '.', '');
                } else {
                    $achievementPercent = '0';
                }
                $response[12] = $achievementPercent;
            } else {
                if (!isset($response[10])) {
                    $response[10] = '0';
                }
                if (!isset($response[11])) {
                    $response[11] = '0';
                }
                if (!isset($response[12])) {
                    $response[12] = '0';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Jun' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 6, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 6, 1)->endOfMonth()->toDateString();
                $response[13] = $data['targets'][$key];
                $response[14] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[14] = $data['achievements'][$key]??'';
                if (isset($response[13]) && isset($response[14]) && !empty($response[14]) && !empty($response[13])) {
                    $achievementPercent = ($response[13] == 0) ? 0 : number_format(($response[14] * 100 / $response[13]), 2, '.', '');
                } else {
                    $achievementPercent = '0';
                }
                $response[15] = $achievementPercent;
            } else {
                if (!isset($response[13])) {
                    $response[13] = '0';
                }
                if (!isset($response[14])) {
                    $response[14] = '0';
                }
                if (!isset($response[15])) {
                    $response[15] = '0';
                }
            }
        }

        $response[17] = '=H' . $this->rowIndex . ' + K' . $this->rowIndex . ' + N' . $this->rowIndex;
        $response[18] = '=I' . $this->rowIndex . ' + L' . $this->rowIndex . ' + O' . $this->rowIndex;
        $response[19] = '=ROUND((J' . $this->rowIndex . ' + M' . $this->rowIndex . ' + P' . $this->rowIndex . ') / 3,2)';

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Jul' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 7, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 7, 1)->endOfMonth()->toDateString();
                $response[20] = $data['targets'][$key];
                $response[21] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[21] = $data['achievements'][$key]??'';
                if (isset($response[20]) && isset($response[21]) && !empty($response[21]) && !empty($response[20])) {
                    $achievementPercent = ($response[20] == 0) ? 0 : number_format(($response[21] * 100 / $response[20]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[22] = $achievementPercent;
            } else {
                if (!isset($response[20])) {
                    $response[20] = '';
                }
                if (!isset($response[21])) {
                    $response[21] = '';
                }
                if (!isset($response[22])) {
                    $response[22] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Aug' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 8, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 8, 1)->endOfMonth()->toDateString();
                $response[23] = $data['targets'][$key];
                $response[24] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[24] = $data['achievements'][$key]??'';
                if (isset($response[23]) && isset($response[24]) && !empty($response[24]) && !empty($response[23])) {
                    $achievementPercent = ($response[23] == 0) ? 0 : number_format(($response[24] * 100 / $response[23]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[25] = $achievementPercent;
            } else {
                if (!isset($response[23])) {
                    $response[23] = '';
                }
                if (!isset($response[24])) {
                    $response[24] = '';
                }
                if (!isset($response[25])) {
                    $response[25] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Sep' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 9, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 9, 1)->endOfMonth()->toDateString();
                $response[26] = $data['targets'][$key];
                $response[27] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[27] = $data['achievements'][$key]??'';
                if (isset($response[26]) && isset($response[27]) && !empty($response[27]) && !empty($response[26])) {
                    $achievementPercent = ($response[26] == 0) ? 0 : number_format(($response[27] * 100 / $response[26]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[28] = $achievementPercent;
            } else {
                if (!isset($response[26])) {
                    $response[26] = '';
                }
                if (!isset($response[27])) {
                    $response[27] = '';
                }
                if (!isset($response[28])) {
                    $response[28] = '';
                }
            }
        }

        $response[29] = '=T' . $this->rowIndex . ' + W' . $this->rowIndex . ' + Z' . $this->rowIndex;
        $response[30] = '=U' . $this->rowIndex . ' + X' . $this->rowIndex . ' + AA' . $this->rowIndex;
        $response[31] = '=ROUND((V' . $this->rowIndex . ' + Y' . $this->rowIndex . ' + AB' . $this->rowIndex . ') / 3,2)';


        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Oct' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 10, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 10, 1)->endOfMonth()->toDateString();
                $response[32] = $data['targets'][$key];
                $response[33] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[33] = $data['achievements'][$key]??'';
                if (isset($response[32]) && isset($response[33]) && !empty($response[33]) && !empty($response[32])) {
                    $achievementPercent = ($response[32] == 0) ? 0 : number_format(($response[33] * 100 / $response[32]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[34] = $achievementPercent;
            } else {
                if (!isset($response[32])) {
                    $response[32] = '';
                }
                if (!isset($response[33])) {
                    $response[33] = '';
                }
                if (!isset($response[34])) {
                    $response[34] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Nov' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 11, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 11, 1)->endOfMonth()->toDateString();
                $response[35] = $data['targets'][$key];
                $response[36] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[36] = $data['achievements'][$key]??'';
                if (isset($response[35]) && isset($response[36]) && !empty($response[36]) && !empty($response[35])) {
                    $achievementPercent = ($response[35] == 0) ? 0 : number_format(($response[36] * 100 / $response[35]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[37] = $achievementPercent;
            } else {
                if (!isset($response[35])) {
                    $response[35] = '';
                }
                if (!isset($response[36])) {
                    $response[36] = '';
                }
                if (!isset($response[37])) {
                    $response[37] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Dec' && $f_year_array[0] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 12, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 12, 1)->endOfMonth()->toDateString();
                $response[38] = $data['targets'][$key];
                $response[39] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[39] = $data['achievements'][$key]??'';
                if (isset($response[38]) && isset($response[39]) && !empty($response[39]) && !empty($response[38])) {
                    $achievementPercent = ($response[38] == 0) ? 0 : number_format(($response[39] * 100 / $response[38]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[40] = $achievementPercent;
            } else {
                if (!isset($response[38])) {
                    $response[38] = '';
                }
                if (!isset($response[39])) {
                    $response[39] = '';
                }
                if (!isset($response[40])) {
                    $response[40] = '';
                }
            }
        }

        $response[41] = '=AF' . $this->rowIndex . ' + AI' . $this->rowIndex . ' + AL' . $this->rowIndex;
        $response[42] = '=AG' . $this->rowIndex . ' + AJ' . $this->rowIndex . ' + AM' . $this->rowIndex;
        $response[43] = '=ROUND((AH' . $this->rowIndex . ' + AK' . $this->rowIndex . ' + AN' . $this->rowIndex . ') / 3,2)';

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Jan' && $f_year_array[1] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 1, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 1, 1)->endOfMonth()->toDateString();
                $response[44] = $data['targets'][$key];
                $response[45] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[45] = $data['achievements'][$key]??'';
                if (isset($response[44]) && isset($response[45]) && !empty($response[45]) && !empty($response[44])) {
                    $achievementPercent = ($response[44] == 0) ? 0 : number_format(($response[45] * 100 / $response[44]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[46] = $achievementPercent;
            } else {
                if (!isset($response[44])) {
                    $response[44] = '';
                }
                if (!isset($response[45])) {
                    $response[45] = '';
                }
                if (!isset($response[46])) {
                    $response[46] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Feb' && $f_year_array[1] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 2, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 2, 1)->endOfMonth()->toDateString();
                $response[47] = $data['targets'][$key];
                $response[48] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[48] = $data['achievements'][$key]??'';
                if (isset($response[47]) && isset($response[48]) && !empty($response[48]) && !empty($response[47])) {
                    $achievementPercent = ($response[47] == 0) ? 0 : number_format(($response[48] * 100 / $response[47]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[49] = $achievementPercent;
            } else {
                if (!isset($response[47])) {
                    $response[47] = '';
                }
                if (!isset($response[48])) {
                    $response[48] = '';
                }
                if (!isset($response[49])) {
                    $response[49] = '';
                }
            }
        }

        foreach ($data['months'] as $key => $month) {
            $year = explode(',', $data['years']);
            if ($month == 'Mar' && $f_year_array[1] == $year[$key]) {
                $firstDate = Carbon::createFromDate($year[$key], 3, 1)->startOfMonth()->toDateString();
                $lastDate = Carbon::createFromDate($year[$key], 3, 1)->endOfMonth()->toDateString();
                $response[50] = $data['targets'][$key];
                $response[51] = number_format($this->sale($data, $firstDate, $lastDate) / 100000, 2, '.', '');
                // $response[51] = $data['achievements'][$key]??'';
                if (isset($response[50]) && isset($response[51]) && !empty($response[51]) && !empty($response[50])) {
                    $achievementPercent = ($response[50] == 0) ? 0 : number_format(($response[51] * 100 / $response[50]), 2, '.', '');
                } else {
                    $achievementPercent = '';
                }
                $response[52] = $achievementPercent;
            } else {
                if (!isset($response[50])) {
                    $response[50] = '';
                }
                if (!isset($response[51])) {
                    $response[51] = '';
                }
                if (!isset($response[52])) {
                    $response[52] = '';
                }
            }
        }

        $response[53] = '=AR' . $this->rowIndex . ' + AU' . $this->rowIndex . ' + AX' . $this->rowIndex;
        $response[54] = '=AS' . $this->rowIndex . ' + AV' . $this->rowIndex . ' + AY' . $this->rowIndex;
        $response[55] = '=ROUND((AT' . $this->rowIndex . ' + AW' . $this->rowIndex . ' + AZ' . $this->rowIndex . ') / 3,2)';

        $response[56] = '=Q' . $this->rowIndex . ' + AC' . $this->rowIndex . ' + AO' . $this->rowIndex . ' + BA' . $this->rowIndex;
        $response[57] = '=R' . $this->rowIndex . ' + AD' . $this->rowIndex . ' + AP' . $this->rowIndex . ' + BB' . $this->rowIndex;
        $response[58] = '=IF(BD' . $this->rowIndex . '>0, ROUND(BE' . $this->rowIndex . '/BD' . $this->rowIndex . '*100, 2), 0)';

        $response[60] = $pump_sales > 0 ? $pump_sales : "0.00";
        $response[61] = $motor_sales > 0 ? $motor_sales : "0.00";
        $response[62] = "-";
        $response[63] = $ly_sales > 0 ? $ly_sales : "0.00";
        $response[64] = floatval($ly_sales) > 0 ? round((((floatval($pump_sales) + floatval($motor_sales)) - floatval($ly_sales)) / floatval($ly_sales)) * 100, 2) . '%' : 'LY No Sales';
        $response[65] = $data['customer']['id'] ?? '';
        $response[66] = $data['customer']['userdetails']['getdivision']['division_name'] ?? '';
        $response[67] = $DType;
        $response[68] = $Cquarter;

        $this->rowIndex++;

        // Cells are written in insertion order. Drop Branch (first) and the extra columns after Total
        // (Pump Ach … New Dealer Quarter, keys 60–68); formulas move one column left with Branch.
        $out = [];
        foreach ($response as $key => $value) {
            if ($key === 0 || $key >= 59) {
                continue;
            }
            $out[] = is_string($value) && str_starts_with($value, '=') ? $this->shiftLeft($value) : $value;
        }

        return $out;
    }

    /** "=H5 + K5" → "=G5 + J5" (every cell reference one column to the left). */
    private function shiftLeft(string $formula): string
    {
        return preg_replace_callback('/\b([A-Z]{1,3})(\d+)\b/', function ($m) {
            $index = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($m[1]);
            return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, $index - 1)) . $m[2];
        }, $formula);
    }

    public function styles(Worksheet $sheet) {}

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $lastRow = $event->sheet->getHighestDataRow() + 2;
                $lastColumn = $event->sheet->getHighestDataColumn();

                $col = fn (int $i) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                // A–F: Customer Code … Category (two header rows merged)
                for ($i = 1; $i <= 6; $i++) {
                    $event->sheet->mergeCells($col($i) . '1:' . $col($i) . '2');
                }
                // 12 months + 4 quarters + Total, 3 columns each (Tgt / Ach / Ach%)
                for ($g = 0; $g < 17; $g++) {
                    $start = 7 + $g * 3;
                    $event->sheet->mergeCells($col($start) . '1:' . $col($start + 2) . '1');
                }

                $event->sheet->getStyle('A1:' . $lastColumn . '2')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '336677'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                ]);

                $event->sheet->getStyle('A3:' . $lastColumn . '' . ($lastRow - 2))->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['argb' => '000000'],
                        ],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                    ],
                ]);
            },
        ];
    }

    private array $masterDistributors = [];

    /** Distributor codes of the target row: target code, then the customer's SAP / customer code. */
    private function codes($data): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), [
            $data['customer_code'],
            $data['customer']['sap_code'] ?? null,
            $data['customer']['customer_code'] ?? null,
        ]))));
    }

    /** Master distributor of the target row (matched on distributor code), cached per code. */
    private function masterDistributor($data): ?\App\Models\MasterDistributor
    {
        $codes = $this->codes($data);
        if (empty($codes)) {
            return null;
        }
        $key = implode('|', $codes);
        if (!array_key_exists($key, $this->masterDistributors)) {
            $found = \App\Models\MasterDistributor::whereIn('distributor_code', $codes)->get()->keyBy('distributor_code');
            $this->masterDistributors[$key] = collect($codes)->map(fn ($c) => $found[$c] ?? null)->filter()->first();
        }

        return $this->masterDistributors[$key];
    }

    /**
     * City of the target row, first one that is filled: customer address, master distributor
     * billing / shipping city, any SAP invoice of the code that has a city.
     */
    private function cityName($data, $sap): string
    {
        $md = $this->masterDistributor($data);
        $candidates = [
            fn () => $data['customer']['customeraddress']['cityname']['city_name'] ?? null,
            fn () => $md ? $md->billing_city_export_name : null,
            fn () => $md && $md->shipping_city ? (is_numeric($md->shipping_city) ? \App\Models\City::find($md->shipping_city)?->city_name : $md->shipping_city) : null,
            fn () => $sap->city ?? null,
            fn () => empty($this->codes($data)) ? null : DB::table('sap_primary_sales')->whereIn('bill_to_code', $this->codes($data))
                ->whereNotNull('city')->where('city', '!=', '')->orderByDesc('posting_date')->value('city'),
        ];
        foreach ($candidates as $candidate) {
            $city = trim((string) $candidate());
            if ($city !== '') {
                return $city;
            }
        }

        return '-';
    }

    /** First filled value of the candidates (closures are called lazily), else '-'. */
    private function firstFilled(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $value = trim((string) $candidate());
            if ($value !== '' && $value !== '-') {
                return $value;
            }
        }

        return '-';
    }

    /**
     * State of the target row: customer address, master distributor billing / shipping state,
     * latest SAP invoice, any SAP invoice of the code that has a state.
     */
    private function stateName($data, $sap): string
    {
        $md = $this->masterDistributor($data);
        $codes = $this->codes($data);

        return $this->firstFilled([
            fn () => $data['customer']['customeraddress']['statename']['state_name'] ?? null,
            fn () => $md ? $md->billing_state_export_name : null,
            fn () => $md && $md->shipping_state ? (is_numeric($md->shipping_state) ? \App\Models\State::find($md->shipping_state)?->state_name : $md->shipping_state) : null,
            fn () => $sap->customer_state ?? null,
            fn () => empty($codes) ? null : DB::table('sap_primary_sales')->whereIn('bill_to_code', $codes)
                ->whereNotNull('customer_state')->where('customer_state', '!=', '')->orderByDesc('posting_date')->value('customer_state'),
        ]);
    }

    /**
     * Employee of the target row: SAP sales person by dealer code, latest primary sale of the customer,
     * SAP sales person by any code of the dealer, customer's executive, sales executives of the
     * master distributor, customer's creator.
     */
    private function employeeName($data, $sapPerson, $primaryPerson): string
    {
        $codes = $this->codes($data);
        $md = $this->masterDistributor($data);

        return $this->firstFilled([
            fn () => $sapPerson,
            fn () => $primaryPerson,
            fn () => empty($codes) ? null : \App\Models\SapPrimarySale::dashboardQuery()->whereIn('dealer_code', $codes)
                ->whereNotNull('sales_person')->where('sales_person', '!=', '')->orderByDesc('invoice_date')->value('sales_person'),
            fn () => !empty($data['customer']['executive_id']) ? User::whereKey($data['customer']['executive_id'])->value('name') : null,
            fn () => $md ? $md->salesExecutives()->pluck('name')->filter()->implode(', ') : null,
            fn () => $data['customer']['createdbyname']['name'] ?? null,
        ]);
    }

    /** Sale of the target's dealer in a date range: SAP (Value after discount) by code, else old primary_sales by customer. */
    private function sale($data, string $from, string $to): float
    {
        if (!empty($data['customer_code'])) {
            return (float) DB::table('sap_primary_sales')->where('bill_to_code', $data['customer_code'])
                ->whereBetween('posting_date', [$from, $to])->sum('value_after_discount');
        }

        return (float) PrimarySales::where('customer_id', $data['customer_id'])->where('invoice_date', '>=', $from)->where('invoice_date', '<=', $to)->sum('net_amount');
    }
}
