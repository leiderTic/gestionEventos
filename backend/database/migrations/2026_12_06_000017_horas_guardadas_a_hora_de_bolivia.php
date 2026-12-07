<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La aplicación pasa de UTC a la zona de Bolivia (APP_TIMEZONE=America/La_Paz, UTC−4 sin horario de verano).
 * Las columnas `timestamp without time zone` guardaban la hora UTC: se restan 4 horas para que conserven su hora real
 * al leerse como hora local. Las columnas de solo fecha no cambian.
 *
 * En una base nueva (migrate:fresh) no hay datos de operación todavía y lo que crean las migraciones ya está en hora
 * local: sin cotizaciones no se ajusta nada.
 *
 * Respaldo previo: pg_dump completo. Sin vuelta atrás automática (restaurar el respaldo).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (config('app.timezone') !== 'America/La_Paz' || !DB::table('cotizaciones')->exists()) {
            return;
        }

        $columnas = DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('data_type', 'timestamp without time zone')
            ->get(['table_name', 'column_name'])
            ->groupBy('table_name');

        DB::transaction(function () use ($columnas) {
            foreach ($columnas as $tabla => $cols) {
                $sets = $cols->map(fn($c) => "\"{$c->column_name}\" = \"{$c->column_name}\" - interval '4 hours'")->implode(', ');
                DB::statement("UPDATE \"{$tabla}\" SET {$sets}");
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Migración sin vuelta atrás: restaure el respaldo previo (pg_dump).');
    }
};
