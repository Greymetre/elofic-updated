<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\ProductDetails;
use App\Models\Subcategory;
use App\Services\ProductSyncStatus;

class SyncProducts extends Command
{
    /** Cache key held while a sync runs, so the scheduler and the CRM button never run it twice at once. */
    public const RUNNING_KEY = 'product-sync-running';

    /** Hours (Asia/Kolkata) the scheduler runs this; Kernel and the CRM "next auto sync" both read it. */
    public const SCHEDULE_HOURS = [0, 12];

    /** --by value the scheduler uses (no --by given). */
    public const SCHEDULER = 'Scheduler';

    protected $signature = 'sync:products {--by= : Who started the run (shown in the CRM); empty = Scheduler}';
    protected $description = 'Sync products from external API';

    public function handle()
    {
        if (!Cache::add(self::RUNNING_KEY, now()->toIso8601String(), now()->addMinutes(30))) {
            $this->warn('Product sync is already running.');
            return self::FAILURE;
        }

        $by = $this->option('by') ?: self::SCHEDULER;

        try {
            $result = $this->syncProducts();
            ProductSyncStatus::record($result + ['status' => 'success', 'at' => now()->toIso8601String(), 'by' => $by]);
            $this->info("Product sync completed: received {$result['received']}, created {$result['created']}, updated {$result['updated']}, unchanged {$result['unchanged']}");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::channel('product_sync')->error('Product sync failed', ['error' => $e->getMessage()]);
            ProductSyncStatus::record(['status' => 'failed', 'at' => now()->toIso8601String(), 'by' => $by, 'message' => $e->getMessage()]);
            $this->error('Product sync failed: ' . $e->getMessage());
            return self::FAILURE;
        } finally {
            Cache::forget(self::RUNNING_KEY);
        }
    }

    /** Pull the catalogue and upsert products; returns the counts. Throws if the API cannot be read. */
    private function syncProducts(): array
    {
        $created = 0;
        $updated = 0;
        $unchanged = 0;

        // Products without a segment are mapped to the "All" segment so the app can show/filter them.
        $defaultSubcategoryId = Subcategory::where('subcategory_name', 'All')->where('active', 'Y')->value('id');
        $segmentIds = $this->activeSegmentsByCode();
        $segmentCounts = [];   // segment label => products placed there this run
        $unmappedGroups = [];  // mat_group with no active segment => product count

        $response = Http::timeout(120)->get('http://103.25.175.214:9297/api/catelogdata');

        if (!$response->successful()) {
            Log::channel('product_sync')->error('Product sync API failed', [
                'status' => $response->status(),
            ]);
            throw new \RuntimeException('Catalogue API returned HTTP ' . $response->status());
        }

        $products = $response->json()['data'] ?? null;
        if (!is_array($products)) {
            throw new \RuntimeException('Catalogue API response has no data list');
        }

        foreach ($products as $item) {

            // 🔹 UNIQUE FIELD (important)
            $productCode = $item['mat_number'] ?? null;

            // 🔹 FIND OR NEW
            $product = Product::firstOrNew([
                'product_code' => $productCode
            ]);
            $isNewProduct = !$product->exists;

            // 🔹 MAP DATA
            $product->fill([
                // 'product_no' => $item['product_no']??"",
                'product_code' => $item['mat_number'] ?? null,
                // 'sap_code' => $item['mat_number'] ?? null,
                'hsn_sac' => $item['kbetr'] ?? 0,
                'product_name' => $item['mat_description'] ?? null,
                'description' => $item['mat_description'] ?? null,
                'hsn_sac_no' => $item['zwmpack'] ?? null,
                'suc_del' => $item['zcvalue'] ?? null,
                'budget_for_month' => $item['znpoint'] ?? null,
                'product_no' => $item['prodid'] ?? '',
                // API creation date -> drives automatic NPD tag (npd_excluded is never touched by sync)
                'launch_date' => $this->parseEntryDate($item['entry_date'] ?? null) ?? $product->launch_date,
                
                // 'hsn_sac' => $item['hsn_sac'] ?? null,
                // 'product_image' => $item['image'] ?? null,
                'active' => "Y"
            ]);

            // 🔹 SEGMENT from mat_group (matched on segment sap_code / name). SAP is the source of truth,
            // so this overwrites the segment every run. Blank mat_group, or no ACTIVE segment for it
            // (inactive segments are hidden in the app), puts the product in "All". Never creates segments.
            $matGroup = strtoupper(trim((string) ($item['mat_group'] ?? '')));
            $segmentId = ($matGroup !== '' && isset($segmentIds[$matGroup])) ? $segmentIds[$matGroup] : null;
            if ($segmentId) {
                $product->subcategory_id = $segmentId;
                $segmentCounts[$matGroup] = ($segmentCounts[$matGroup] ?? 0) + 1;
            } elseif ($defaultSubcategoryId) {
                $product->subcategory_id = $defaultSubcategoryId;
                $segmentCounts['All'] = ($segmentCounts['All'] ?? 0) + 1;
                if ($matGroup !== '') {
                    $unmappedGroups[$matGroup] = ($unmappedGroups[$matGroup] ?? 0) + 1;
                }
            }

            $productChanges = array_keys($product->getDirty());
            if (!empty($productChanges)) {
                $product->save();
            }

            // =========================
            // 🔥 PRODUCT DETAILS
            // =========================

            // if (!empty($item['details'])) {

                // foreach ($item['details'] as $detail) {

                    $productDetail = ProductDetails::firstOrNew([
                        'product_id' => $product->id,
                        // 'ean_code' => $item['ean_code'] ?? null
                    ]);

                    $productDetail->fill([
                        'detail_title' => $item['mat_description'] ?? '',
                        'budget_for_month' => $item['znpoint'] ?? null,
                        'mrp' => $item['kbetr'] ?? 0,
                        'price' => $item['kbetr'] ?? 0,
                        // 'selling_price' => $item['selling_price'] ?? 0,
                        // 'gst' => $item['gst'] ?? 0,
                        // 'stock_qty' => $item['stock'] ?? 0,
                        // 'isprimary' => $item['is_primary'] ?? 0,
                    ]);

                    $detailChanges = array_keys($productDetail->getDirty());
                    if (!empty($detailChanges)) {
                        $productDetail->save();
                    }

                    if ($isNewProduct) {
                        $created++;
                        $action = 'created';
                    } elseif (!empty($productChanges) || !empty($detailChanges)) {
                        $updated++;
                        $action = 'updated';
                    } else {
                        $unchanged++;
                        continue;
                    }

                    Log::channel('product_sync')->info('Product sync item', [
                        'action' => $action,
                        'product_id' => $product->id,
                        'product_code' => $product->product_code,
                        'product_name' => $product->product_name,
                        'product_fields' => $productChanges,
                        'detail_fields' => $detailChanges,
                    ]);
                // }
            // }
        }

        $result = [
            'received' => count($products),
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
        ];
        Log::channel('product_sync')->info('Product sync completed', $result);

        arsort($segmentCounts);
        Log::channel('product_sync')->info('Product sync segments', [
            'by_segment' => $segmentCounts,
            'mat_group_without_active_segment' => $unmappedGroups, // these went to "All"
        ]);

        return $result + ['segments' => $segmentCounts, 'unmapped_groups' => $unmappedGroups];
    }

    /**
     * Active segments (except "All") keyed by upper-cased sap_code and name, so "PV" finds the
     * segment whose sap_code is PV even after it is renamed to e.g. "Passenger Vehicle" in the CRM.
     * sap_code wins over a name clash.
     */
    private function activeSegmentsByCode(): array
    {
        $byName = [];
        $byCode = [];
        foreach (Subcategory::where('active', 'Y')->get(['id', 'subcategory_name', 'sap_code']) as $segment) {
            $name = strtoupper(trim((string) $segment->subcategory_name));
            if ($name === 'ALL') {
                continue;
            }
            if ($name !== '') {
                $byName[$name] = $segment->id;
            }
            $code = strtoupper(trim((string) $segment->sap_code));
            if ($code !== '') {
                $byCode[$code] = $segment->id;
            }
        }
        return $byCode + $byName;
    }

    /** Parse the API entry_date (e.g. "2025-07-28 22:38:51"); null for empty / zero / invalid values. */
    private function parseEntryDate($value): ?\Carbon\Carbon
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value);
        } catch (\Throwable $e) {
            Log::channel('product_sync')->warning('Invalid entry_date from product API', ['entry_date' => $value]);
            return null;
        }
    }
}
