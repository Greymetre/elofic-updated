<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One invoice line from the SAP primary sales (billing) export.
 */
class SapPrimarySale extends Model
{
    protected $table = 'sap_primary_sales';

    /**
     * Excel column heading => DB column, in the exact order of the SAP file.
     * Used for the template, the import (matched by heading) and the export.
     */
    public const COLUMNS = [
        'Commercial invoice No' => 'commercial_invoice_no',
        'GST  invoice No'       => 'gst_invoice_no',
        'Inv. Posting date'     => 'posting_date',
        'Due Date'              => 'due_date',
        'Customer PO No'        => 'customer_po_no',
        'Customer PO Date'      => 'customer_po_date',
        'Bill to code'          => 'bill_to_code',
        'Bill to Name'          => 'bill_to_name',
        'Total quantity'        => 'quantity',
        'Item code'             => 'item_code',
        'Item code description' => 'item_description',
        'Material Group 1'      => 'material_group_1',
        'Plant'                 => 'plant',
        'Material group desc'   => 'material_group_desc',
        'Basic Value'           => 'basic_value',
        'Trade Dis value'       => 'trade_dis_value',
        'Trade Dis Manual'      => 'trade_dis_manual',
        'Net Value in INR'      => 'net_value',
        'Total amount in INR'   => 'total_amount',
        'Customer state name'   => 'customer_state',
        'City'                  => 'city',
        'Cash Discount Rate'    => 'cash_discount_rate',
        'Cash Discount value'   => 'cash_discount_value',
        'Cancelled'             => 'cancelled',
        'Cancelled Document'    => 'cancelled_document',
        'Billing type'          => 'billing_type',
        'Inco Terms'            => 'inco_terms',
    ];

    /** Extra columns in the export / re-import file. */
    public const ID_HEADING = 'System ID';
    public const DELETE_HEADING = 'Delete (Y/N)';

    public const DATE_COLUMNS = ['posting_date', 'due_date', 'customer_po_date'];

    public const NUMBER_COLUMNS = [
        'quantity', 'basic_value', 'trade_dis_value', 'trade_dis_manual', 'net_value',
        'total_amount', 'cash_discount_rate', 'cash_discount_value',
    ];

    protected $guarded = ['id'];

    protected $appends = ['line_id'];

    protected $casts = [
        'posting_date' => 'date',
        'due_date' => 'date',
        'customer_po_date' => 'date',
    ];

    /**
     * Basic Value − Trade Dis value − Trade Dis Manual.
     * SAP stores discounts as negative numbers (e.g. -914.40), so the
     * discount amounts are subtracted as positive values.
     */
    /** A Distributor login sees only the lines billed to its own code (Bill to code = distributor_code). */
    public function scopeVisibleToAuth($query)
    {
        if (isDistributorUser()) {
            $query->whereIn('bill_to_code', authDistributorCodes());
        }

        return $query;
    }

    public static function valueAfterDiscount($basic, $tradeDis, $tradeManual): float
    {
        return round((float) $basic - abs((float) $tradeDis) - abs((float) $tradeManual), 2);
    }

    /** System generated line id shown to users, e.g. PS0000123. */
    public function getLineIdAttribute(): ?string
    {
        return $this->id ? self::formatLineId($this->id) : null;
    }

    public static function formatLineId(int $id): string
    {
        return 'PS' . str_pad((string) $id, 7, '0', STR_PAD_LEFT);
    }

    /** "PS0000123" / "123" => 123, anything else => null. */
    public static function parseLineId($value): ?int
    {
        $value = strtoupper(trim((string) $value));
        if (preg_match('/^(?:PS)?0*(\d+)$/', $value, $m) && (int) $m[1] > 0) {
            return (int) $m[1];
        }
        return null;
    }

    /**
     * SAP lines under the old primary_sales column names, for the web and API dashboards:
     *   invoiceno, invoice_date, net_amount (= value_after_discount), quantity,
     *   dealer_code, dealer, state, city, branch (= customer state),
     *   emp_code / sales_person / final_branch = executive (and their branch) of the Bill to code:
     *   master_distributors.distributor_code (first sales executive), else customers.sap_code.
     * Use as DB::table-like builder: SapPrimarySale::dashboardQuery()->where(...)->sum('net_amount').
     *
     * Pass $from / $to (Y-m-d) when the caller filters on invoice_date: the range is then applied on the
     * indexed sps.posting_date *inside* the derived table, so the executive / branch lookups only run for
     * the rows of that period instead of the whole table (MySQL 5.7 / MariaDB do not push an outer WHERE
     * into a grouped derived table). Rows returned are the same; callers may still filter invoice_date.
     */
    public static function dashboardQuery(?string $from = null, ?string $to = null)
    {
        return DB::query()->fromSub(self::dashboardSource($from, $to), 'primary_sales');
    }

    public static function dashboardSource(?string $from = null, ?string $to = null)
    {
        $has = Cache::remember('sap_primary_sales:link_columns', 3600, fn () => [
            'sap_code' => Schema::hasColumn('customers', 'sap_code'),
            'deleted_at' => Schema::hasColumn('customers', 'deleted_at'),
            'distributors' => Schema::hasTable('master_distributors'),
            'distributors_deleted_at' => Schema::hasTable('master_distributors') && Schema::hasColumn('master_distributors', 'deleted_at'),
        ]);

        $query = DB::table('sap_primary_sales as sps')
            ->selectRaw('sps.id as id, sps.commercial_invoice_no as invoiceno, sps.posting_date as invoice_date,
                sps.value_after_discount as net_amount, sps.quantity as quantity,
                sps.bill_to_code as dealer_code, sps.bill_to_name as dealer,
                sps.customer_state as state, sps.city as city, sps.customer_state as branch,
                sps.item_code as item_code, sps.item_description as item_description,
                sps.material_group_1 as material_group_1, sps.material_group_desc as material_group_desc');
        if ($from !== null && $to !== null) {
            $query->whereBetween('sps.posting_date', [$from, $to]);
        }

        // executive of the Bill to code: master_distributors (first sales executive), else customers.sap_code
        $exec = [];
        if ($has['distributors']) {
            $distributors = DB::table('master_distributors')
                ->selectRaw("TRIM(distributor_code) as code, MIN(CAST(JSON_UNQUOTE(JSON_EXTRACT(sales_executive_id, '$[0]')) AS UNSIGNED)) as executive_id")
                ->whereNotNull('distributor_code')->where('distributor_code', '<>', '')
                ->whereRaw('JSON_VALID(sales_executive_id)')
                ->when($has['distributors_deleted_at'], fn ($q) => $q->whereNull('deleted_at'))
                ->groupByRaw('TRIM(distributor_code)');
            $query->leftJoinSub($distributors, 'psd', 'psd.code', '=', 'sps.bill_to_code');
            $exec[] = 'NULLIF(psd.executive_id, 0)';
        }
        if ($has['sap_code']) {
            // one row per SAP code, so a duplicate customer never double counts a sale
            $customers = DB::table('customers')
                ->selectRaw('TRIM(sap_code) as sap_code, MAX(executive_id) as executive_id')
                ->whereNotNull('sap_code')->where('sap_code', '<>', '')
                ->when($has['deleted_at'], fn ($q) => $q->whereNull('deleted_at'))
                ->groupByRaw('TRIM(sap_code)');
            $query->leftJoinSub($customers, 'psc', 'psc.sap_code', '=', 'sps.bill_to_code');
            $exec[] = 'psc.executive_id';
        }

        if ($exec) {
            $execSql = count($exec) > 1 ? 'COALESCE(' . implode(', ', $exec) . ')' : $exec[0];
            $query->leftJoin('users as psu', 'psu.id', '=', DB::raw($execSql))
                ->leftJoin('branches as psb', 'psb.id', '=', DB::raw("CAST(SUBSTRING_INDEX(psu.branch_id, ',', 1) AS UNSIGNED)"))
                ->addSelect(['psu.id as user_id', 'psu.employee_codes as emp_code', 'psu.name as sales_person', 'psb.id as branch_id', 'psb.branch_name as final_branch']);
        } else {
            $query->addSelect([DB::raw('NULL as user_id'), DB::raw('NULL as emp_code'), DB::raw('NULL as sales_person'), DB::raw('NULL as branch_id'), DB::raw('NULL as final_branch')]);
        }

        return $query;
    }
}
