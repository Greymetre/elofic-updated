<?php

namespace App\Console\Commands;

use App\Services\RolePermissionService;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    protected $signature = 'permissions:sync
        {--roles : Also add the default permissions from config/permission_catalog.php to each role}
        {--dry-run : Show what would change without saving}';

    protected $description = 'Create missing permissions, fix misspelled names/guards, and optionally apply role defaults';

    public function handle(): int
    {
        $log = RolePermissionService::make()->syncCatalog(
            applyRoleDefaults: (bool) $this->option('roles'),
            dryRun: (bool) $this->option('dry-run'),
        );

        $titles = [
            'guards' => 'Guard fixes',
            'renamed' => 'Renamed',
            'created' => 'Created',
            'role_defaults' => 'Role defaults',
        ];
        foreach ($titles as $key => $title) {
            $items = $log[$key] ?? [];
            $this->info("{$title}: " . count($items));
            foreach ($items as $line) {
                $this->line("  - {$line}");
            }
        }

        if ($this->option('dry-run')) {
            $this->warn('Dry run – nothing was saved.');
        }

        return self::SUCCESS;
    }
}
