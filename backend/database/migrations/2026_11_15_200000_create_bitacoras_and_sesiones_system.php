<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla de sesiones de usuario (auditoría de login/logout y actividad)
        Schema::create('sesiones_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('token_id', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('login_at')->useCurrent();
            $table->timestamp('last_activity_at')->useCurrent();
            $table->timestamp('logout_at')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'activa']);
        });

        // 2. Tabla general de bitácora
        Schema::create('bitacoras', function (Blueprint $table) {
            $table->id();
            $table->string('tabla', 60);
            $table->bigInteger('registro_id');
            $table->string('accion', 15); // INSERT, UPDATE, DELETE
            $table->jsonb('dato_viejo')->nullable();
            $table->jsonb('dato_nuevo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sesion_id')->nullable()->constrained('sesiones_usuario')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tabla', 'registro_id']);
            $table->index('user_id');
            $table->index('created_at');
        });

        // 3. Función PL/pgSQL genérica e inviolable en PostgreSQL
        DB::unprepared("
            CREATE OR REPLACE FUNCTION fn_auditar_tabla()
            RETURNS TRIGGER AS $$
            DECLARE
                v_user_id BIGINT;
                v_sesion_id BIGINT;
                v_ip_address VARCHAR(45);
                v_viejo JSONB := NULL;
                v_nuevo JSONB := NULL;
                v_reg_id BIGINT;
            BEGIN
                -- Capturar variables de sesión inyectadas por la aplicación
                BEGIN
                    v_user_id := nullif(current_setting('app.user_id', true), '')::bigint;
                EXCEPTION WHEN OTHERS THEN
                    v_user_id := NULL;
                END;

                BEGIN
                    v_sesion_id := nullif(current_setting('app.sesion_id', true), '')::bigint;
                EXCEPTION WHEN OTHERS THEN
                    v_sesion_id := NULL;
                END;

                BEGIN
                    v_ip_address := nullif(current_setting('app.ip_address', true), '');
                EXCEPTION WHEN OTHERS THEN
                    v_ip_address := NULL;
                END;

                IF (TG_OP = 'UPDATE') THEN
                    v_viejo := to_jsonb(OLD);
                    v_nuevo := to_jsonb(NEW);
                    v_reg_id := NEW.id;
                ELSIF (TG_OP = 'DELETE') THEN
                    v_viejo := to_jsonb(OLD);
                    v_reg_id := OLD.id;
                ELSIF (TG_OP = 'INSERT') THEN
                    v_nuevo := to_jsonb(NEW);
                    v_reg_id := NEW.id;
                END IF;

                INSERT INTO bitacoras (
                    tabla,
                    registro_id,
                    accion,
                    dato_viejo,
                    dato_nuevo,
                    user_id,
                    sesion_id,
                    ip_address,
                    created_at
                ) VALUES (
                    TG_TABLE_NAME,
                    v_reg_id,
                    TG_OP,
                    v_viejo,
                    v_nuevo,
                    v_user_id,
                    v_sesion_id,
                    v_ip_address,
                    now()
                );

                IF (TG_OP = 'DELETE') THEN
                    RETURN OLD;
                ELSE
                    RETURN NEW;
                END IF;
            END;
            $$ LANGUAGE plpgsql;
        ");

        // 4. Triggers en tablas críticas
        $tablasAuditar = [
            'cotizaciones',
            'cotizacion_cliente',
            'clientes',
            'pagos',
            'reservas'
        ];

        foreach ($tablasAuditar as $tabla) {
            DB::unprepared("
                DROP TRIGGER IF EXISTS trg_audit_{$tabla} ON {$tabla};
                CREATE TRIGGER trg_audit_{$tabla}
                AFTER INSERT OR UPDATE OR DELETE ON {$tabla}
                FOR EACH ROW EXECUTE FUNCTION fn_auditar_tabla();
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tablasAuditar = [
            'cotizaciones',
            'cotizacion_cliente',
            'clientes',
            'pagos',
            'reservas'
        ];

        foreach ($tablasAuditar as $tabla) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_audit_{$tabla} ON {$tabla};");
        }

        DB::unprepared("DROP FUNCTION IF EXISTS fn_auditar_tabla();");
        Schema::dropIfExists('bitacoras');
        Schema::dropIfExists('sesiones_usuario');
    }
};
