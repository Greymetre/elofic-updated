<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which SAP Bill to codes (Primary Sales) are not linked to any user?
 * A code is linked through master_distributors.distributor_code (sales_executive_id)
 * or customers.sap_code (executive_id). Unlinked sales give no target achievement.
 */
class CheckPrimarySalesLinks extends Command
{
    protected $signature = 'primary-sales:check-links {--from= : Y-m-d} {--to= : Y-m-d}';

    protected $description = 'List SAP primary sales Bill to codes that are not linked to a sales executive';

    public function handle(): int
    {
        $norm = fn ($c) => ltrim(mb_strtolower(trim((string) $c)), '0');
        $linked = [];
        if (Schema::hasTable('master_distributors')) {
            foreach (DB::table('master_distributors')->get(['distributor_code', 'sales_executive_id']) as $d) {
                $ids = json_decode((string) $d->sales_executive_id, true);
                $ids = array_filter(is_array($ids) ? $ids : [$d->sales_executive_id], fn ($id) => (int) $id > 0);
                if ($ids) {
                    $linked[$norm($d->distributor_code)] = true;
                }
            }
        }
        if (Schema::hasColumn('customers', 'sap_code')) {
            foreach (DB::table('customers')->whereNotNull('executive_id')->whereNotNull('sap_code')->pluck('sap_code') as $code) {
                $linked[$norm($code)] = true;
            }
        }

        $rows = DB::table('sap_primary_sales')
            ->when($this->option('from'), fn ($q, $v) => $q->where('posting_date', '>=', $v))
            ->when($this->option('to'), fn ($q, $v) => $q->where('posting_date', '<=', $v))
            ->groupBy('bill_to_code')
            ->selectRaw('bill_to_code, MAX(bill_to_name) as name, MAX(customer_state) as state, SUM(value_after_discount) as value')
            ->orderByDesc('value')
            ->get();

        $missing = $rows->reject(fn ($r) => isset($linked[$norm($r->bill_to_code)]));
        $total = (float) $rows->sum('value');
        $lost = (float) $missing->sum('value');

        $this->info(sprintf('%d Bill to codes, %d not linked (Rs. %s of Rs. %s = %.1f%% of primary sale has no user).',
            $rows->count(), $missing->count(), number_format($lost, 2), number_format($total, 2), $total ? $lost / $total * 100 : 0));
        if ($missing->isNotEmpty()) {
            $this->table(['Bill to code', 'Name', 'State', 'Value after discount'],
                $missing->map(fn ($r) => [$r->bill_to_code, $r->name, $r->state, number_format((float) $r->value, 2)])->all());
            $this->line('Fix: in Master Distributor set Distributor Code = Bill to code and assign the Sales Executive(s).');
        }

        return self::SUCCESS;
    }
}
