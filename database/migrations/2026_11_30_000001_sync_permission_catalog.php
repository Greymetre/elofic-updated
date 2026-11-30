<?php

use App\Services\RolePermissionService;
use Illuminate\Database\Migrations\Migration;

/**
 * Fixes permission names/guards, creates every permission the code checks,
 * and adds each role's default permissions (see config/permission_catalog.php).
 * Additive: nothing a role already has is removed.
 *
 * Re-run any time with: php artisan permissions:sync --roles
 */
return new class extends Migration
{
    public function up(): void
    {
        RolePermissionService::make()->syncCatalog(applyRoleDefaults: true);
    }

    public function down(): void
    {
        // Renames/merges and grants are intentionally not reversed.
    }
};
