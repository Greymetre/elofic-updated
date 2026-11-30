<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
