<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DataSeeder::class,
            MasterDataSeeder::class,
            TipoPagoSeeder::class,
            EstadoPagoSeeder::class,
            ResultadoHabilitacionSeeder::class,
            TipoDocumentoUafSeeder::class,
            CrmReunionSeeder::class,
            TemporadaSeeder::class,
            RolePermissionSeeder::class,
            AreaEstadoSeeder::class,
            CargoSeeder::class,
            UserSeeder::class,
            NaturalezaJuridicaSeeder::class,
            ClienteSeeder::class,
            EventoSeeder::class,
            ServicioSeeder::class,
            ElementoLogisticaSeeder::class,
            FaseOcupacionSeeder::class,
            PlantillaDocumentoSeeder::class,
        ]);
    }
}
