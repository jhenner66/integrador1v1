<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (!Schema::hasColumn('usuarios', 'intentos_fallidos')) {
                    $table->unsignedInteger('intentos_fallidos')->default(0)->after('activo');
                }
                if (!Schema::hasColumn('usuarios', 'bloqueado_hasta')) {
                    $table->dateTime('bloqueado_hasta')->nullable()->after('intentos_fallidos');
                }
            });
        }

        if (Schema::hasTable('historial_usuario')) {
            Schema::table('historial_usuario', function (Blueprint $table) {
                if (!Schema::hasColumn('historial_usuario', 'nivel')) {
                    $table->string('nivel', 15)->default('INFO')->after('id_usuario');
                }
                if (!Schema::hasColumn('historial_usuario', 'ip_origen')) {
                    $table->string('ip_origen', 45)->nullable()->after('detalle');
                }
            });
        }

        if (!Schema::hasTable('eventos_seguridad')) {
            Schema::create('eventos_seguridad', function (Blueprint $table) {
                $table->id('id_evento');
                $table->unsignedBigInteger('id_usuario')->nullable()->index();
                $table->string('email_referencia', 150)->nullable()->index();
                $table->string('nivel', 15)->default('INFO')->index();
                $table->string('tipo_evento', 100);
                $table->string('modulo', 60)->default('autenticacion');
                $table->string('detalle', 255)->nullable();
                $table->string('ip_origen', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->dateTime('fecha')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_seguridad');

        if (Schema::hasTable('historial_usuario')) {
            Schema::table('historial_usuario', function (Blueprint $table) {
                if (Schema::hasColumn('historial_usuario', 'ip_origen')) {
                    $table->dropColumn('ip_origen');
                }
                if (Schema::hasColumn('historial_usuario', 'nivel')) {
                    $table->dropColumn('nivel');
                }
            });
        }

        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (Schema::hasColumn('usuarios', 'bloqueado_hasta')) {
                    $table->dropColumn('bloqueado_hasta');
                }
                if (Schema::hasColumn('usuarios', 'intentos_fallidos')) {
                    $table->dropColumn('intentos_fallidos');
                }
            });
        }
    }
};
