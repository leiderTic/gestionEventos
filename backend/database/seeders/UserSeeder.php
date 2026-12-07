<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Usuarios mínimos de prueba (uno o más por rol) y firmantes institucionales.
     * Los firmantes sin acceso (activo = false, sin rol) existen para resolver nombre y cargo en las notas.
     */
    public function run(): void
    {
        $A = RolePermissionSeeder::ADMIN;
        $C = RolePermissionSeeder::COMERCIAL;
        $U = RolePermissionSeeder::UAF;
        $L = RolePermissionSeeder::LEGAL;
        $J = RolePermissionSeeder::JEFE;

        $users = [
            ["name" => "Administrador Sistema", "username" => "admin", "password" => "Admin2026!", "roles" => [$A]],
            ["name" => "Riery Mauricio Rodríguez Reynal", "username" => "jefe", "password" => "Jefe2026!", "roles" => [$J], "cargo" => Cargo::JEFE_UNIDAD],
            ["name" => "Leider Ticlla",         "password" => "LT2026!", "roles" => [$A]],
            ["name" => "Justo Colquehuanca",    "password" => "JC2026!", "roles" => [$C]],
            ["name" => "Patricia Castillo",     "password" => "PC2026!", "roles" => [$C]],
            ["name" => "Diego Condori",         "password" => "DC2026!", "roles" => [$C]],
            ["name" => "Valentina Choque",      "password" => "VC2026!", "roles" => [$U]],
            ["name" => "Santiago Vargas",       "password" => "SV2026!", "roles" => [$U]],
            ["name" => "Valeria Flores",        "password" => "VF2026!", "roles" => [$L]],
            ["name" => "Alejandro Gutierrez",   "password" => "AG2026!", "roles" => [$L]],
            ["name" => "Gabriela Rojas",        "password" => "GR2026!", "roles" => [$C, $U]],
            // Firmantes sin acceso al sistema
            ["name" => "Humberto Nina Apaza", "username" => "humberto.nina", "roles" => [], "area" => 'UAF', "cargo" => Cargo::JEFE_UAF],
            ["name" => "José Luis Justiniano Castro", "username" => "jose.justiniano", "roles" => [], "area" => 'COMERCIAL', "cargo" => Cargo::ENCARGADO_COMERCIALIZACION],
            ["name" => "Heidy Alicia Burgoa Beltrán", "username" => "heidy.burgoa", "roles" => [], "area" => 'COMERCIAL', "cargo" => 'PROFESIONAL_COMERCIALIZACION',
                "email" => 'heidy.burgoa@economiayfinanzas.gob.bo', "telefono" => '77240445', "contacto_oficial" => true],
        ];

        // Área institucional según el rol técnico principal (Administrador sin área)
        $areaPorRol = [$C => 'COMERCIAL', $U => 'UAF', $L => 'LEGAL', $J => 'JEFATURA'];
        $areaId = Area::pluck('id', 'codigo');
        $cargoPorRol = [$C => 'PROFESIONAL_COMERCIALIZACION'];
        $cargoId = Cargo::pluck('id', 'codigo');

        foreach ($users as $data) {
            $rolPrincipal = $data["roles"][0] ?? null;
            $codigoArea = $data["area"] ?? ($areaPorRol[$rolPrincipal] ?? null);
            $codigoCargo = $data["cargo"] ?? ($cargoPorRol[$rolPrincipal] ?? null);
            $conAcceso = isset($data["password"]);

            $username = $data["username"] ?? Str::slug($data["name"], ".");
            $parts = explode(" ", $data["name"]);
            $alias = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

            $user = User::withTrashed()->updateOrCreate(
                ["username" => $username],
                [
                    "name" => $data["name"],
                    "alias" => $alias,
                    "email" => $data["email"] ?? $username . "@it.com",
                    "telefono" => $data["telefono"] ?? null,
                    "contacto_oficial" => $data["contacto_oficial"] ?? false,
                    "password" => Hash::make($data["password"] ?? Str::random(40)),
                    "email_verified_at" => now(),
                    "activo" => $conAcceso,
                    "area_id" => $codigoArea ? ($areaId[$codigoArea] ?? null) : null,
                    "cargo_id" => $codigoCargo ? ($cargoId[$codigoCargo] ?? null) : null,
                ]
            );

            $user->syncRoles($data["roles"]);
        }
    }
}
