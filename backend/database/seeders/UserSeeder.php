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
    /** Firmantes sin acceso: los crea también su migración (2026_12_09_000001 y 000002) sin tocar a los demás usuarios. */
    public const JEFE_SEGURIDAD = ["name" => "My. Ronal Alejandro Vargas Ruiz", "username" => "ronal.vargas", "roles" => [], "cargo" => Cargo::JEFE_SEGURIDAD];
    public const DIRECTOR_GENERAL = ["name" => "Rodney Melvin Miranda", "username" => "rodney.miranda", "roles" => [], "cargo" => Cargo::DIRECTOR_GENERAL];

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
            // Destinatario de la Nota Interna a Seguridad (Montaje y desmontaje)
            self::JEFE_SEGURIDAD,
            self::DIRECTOR_GENERAL,
        ];

        foreach ($users as $data) {
            self::registrar($data);
        }
    }

    /**
     * Crea o actualiza un usuario por su username. Sin password queda sin acceso (firmante: activo = false, sin rol).
     */
    public static function registrar(array $data): User
    {
        // Área institucional según el rol técnico principal (Administrador sin área)
        $areaPorRol = [RolePermissionSeeder::COMERCIAL => 'COMERCIAL', RolePermissionSeeder::UAF => 'UAF', RolePermissionSeeder::LEGAL => 'LEGAL', RolePermissionSeeder::JEFE => 'JEFATURA'];
        $cargoPorRol = [RolePermissionSeeder::COMERCIAL => 'PROFESIONAL_COMERCIALIZACION'];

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
                "area_id" => $codigoArea ? Area::where('codigo', $codigoArea)->value('id') : null,
                "cargo_id" => $codigoCargo ? Cargo::where('codigo', $codigoCargo)->value('id') : null,
            ]
        );

        $user->syncRoles($data["roles"]);

        return $user;
    }
}
