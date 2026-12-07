<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega campos de atención y preparación operativa a la tabla apartados
     * y amplía los estados permitidos conservando registros históricos.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE apartados MODIFY COLUMN estado ENUM('PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RECOGER', 'VIGENTE', 'CANCELADO', 'VENCIDO', 'ENTREGADO') NOT NULL DEFAULT 'PENDIENTE'"
            );
        } else {
            Schema::table('apartados', function (Blueprint $table): void {
                $table->string('estado', 30)->default('PENDIENTE')->change();
            });
        }

        Schema::table('apartados', function (Blueprint $table): void {
            $table->foreignId('preparacion_usuario_id')
                ->nullable()
                ->after('usuario_gestion_id')
                ->constrained('usuarios')
                ->nullOnDelete();
            $table->dateTime('fecha_inicio_preparacion')
                ->nullable()
                ->after('fecha_vencimiento');
            $table->foreignId('listo_usuario_id')
                ->nullable()
                ->after('preparacion_usuario_id')
                ->constrained('usuarios')
                ->nullOnDelete();
            $table->dateTime('fecha_listo')
                ->nullable()
                ->after('fecha_inicio_preparacion');
            $table->foreignId('cancelacion_usuario_id')
                ->nullable()
                ->after('listo_usuario_id')
                ->constrained('usuarios')
                ->nullOnDelete();
        });
    }

    /**
     * Revierte únicamente las columnas agregadas en la Fase 6.
     */
    public function down(): void
    {
        Schema::table('apartados', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cancelacion_usuario_id');
            $table->dropConstrainedForeignId('listo_usuario_id');
            $table->dropConstrainedForeignId('preparacion_usuario_id');
            $table->dropColumn(['fecha_inicio_preparacion', 'fecha_listo']);
        });
    }
};
