<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permiso del módulo Reportes para Jefe y Administrador. Solo agrega: no toca los permisos que ya tengan los roles
 * (por eso no se llama a RolePermissionSeeder, que los sincroniza).
 */
return new class extends Migration
{
    private const PERMISO = 'reportes.ver';
    private const ROLES = ['Administrador', 'Jefe'];

    public function up(): void
    {
        $permiso = Permission::firstOrCreate(['name' => self::PERMISO, 'guard_name' => 'web']);
        Role::whereIn('name', self::ROLES)->where('guard_name', 'web')->get()->each->givePermissionTo($permiso);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', self::PERMISO)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
