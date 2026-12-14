<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = collect([
            'view_any_career_application',
            'view_career_application',
            'update_career_application',
        ])->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        Role::query()->where('name', 'super_admin')->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('guard_name', 'web')->whereIn('name', [
            'view_any_career_application',
            'view_career_application',
            'update_career_application',
        ])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
