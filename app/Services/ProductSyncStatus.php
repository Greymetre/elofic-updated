<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Last run / last successful run of `sync:products`, kept in a small JSON file
 * (storage/app is git-ignored, so deploys never overwrite it).
 * Falls back to the product-sync log for runs made before this file existed.
 */
class ProductSyncStatus
{
    public static function path(): string
    {
        return storage_path('app/product-sync-status.json');
    }

    /** Save one run. $run: status (success|failed), at, by (SyncProducts::SCHEDULER for cron), received, created, updated, unchanged, message. */
    public static function record(array $run): void
    {
        $data = self::read();
        $data['last_run'] = $run;
        if (($run['status'] ?? null) === 'success') {
            $data['last_success'] = $run;
        }
        $isScheduled = ($run['by'] ?? null) === \App\Console\Commands\SyncProducts::SCHEDULER;
        $data[$isScheduled ? 'last_scheduled' : 'last_manual'] = $run;
        File::put(self::path(), json_encode($data, JSON_PRETTY_PRINT));
    }

    /** ['last_run' => ?array, 'last_success' => ?array] */
    public static function get(): array
    {
        $data = self::read();
        if (empty($data['last_success'])) {
            $fromLog = self::lastSuccessFromLog();
            if ($fromLog) {
                $data['last_success'] = $fromLog;
                $data['last_run'] = $data['last_run'] ?? $fromLog;
            }
        }
        return [
            'last_run' => $data['last_run'] ?? null,
            'last_success' => $data['last_success'] ?? null,
            'last_scheduled' => $data['last_scheduled'] ?? null, // last cron run (success or failed)
            'last_manual' => $data['last_manual'] ?? null,       // last "Sync Now" / manual artisan run
        ];
    }

    private static function read(): array
    {
        if (!File::exists(self::path())) {
            return [];
        }
        $data = json_decode(File::get(self::path()), true);
        return is_array($data) ? $data : [];
    }

    /** Latest "Product sync completed" line from storage/logs/product-sync-*.log. */
    private static function lastSuccessFromLog(): ?array
    {
        $files = glob(storage_path('logs/product-sync-*.log')) ?: [];
        rsort($files); // file names end in Y-m-d, so newest first

        foreach ($files as $file) {
            $lines = @file($file, FILE_IGNORE_NEW_LINES) ?: [];
            for ($i = count($lines) - 1; $i >= 0; $i--) {
                if (preg_match('/^\[(.+?)\].*Product sync completed (\{.*\})/', $lines[$i], $m)) {
                    $counts = json_decode($m[2], true) ?: [];
                    return array_merge($counts, [
                        'status' => 'success',
                        'at' => Carbon::parse($m[1])->toIso8601String(),
                        'by' => null,
                    ]);
                }
            }
        }
        return null;
    }
}
