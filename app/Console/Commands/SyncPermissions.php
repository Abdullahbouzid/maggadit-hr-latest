<?php

namespace App\Console\Commands;

use App\Support\PermissionCatalog;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissions extends Command
{
    protected $signature = 'hr:sync-permissions';

    protected $description = 'Create any missing permissions from the catalog and re-sync every role to it';

    public function handle(): int
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = 0;

        foreach (PermissionCatalog::all() as $permission) {
            $model = Permission::findOrCreate($permission, 'web');
            $created += $model->wasRecentlyCreated ? 1 : 0;
        }

        foreach (PermissionCatalog::roles() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("Permissions synced. {$created} new permission(s) created.");

        return self::SUCCESS;
    }
}
