<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega campos de trazabilidad operativa para compras, recepciones,
     * lotes, cuarentena y kardex de inventario (Fase 4).
     */
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table): void {
            $table->string('folio', 40)->nullable()->unique()->after('usuario_id');
            $table->text('observaciones')->nullable()->after('total');
            $table->text('motivo_cancelacion')->nullable()->after('observaciones');
        });

        Schema::table('recepciones', function (Blueprint $table): void {
            $table->string('folio', 40)->nullable()->unique()->after('usuario_id');
            $table->string('token_operacion', 64)->nullable()->unique()->after('observaciones');
        });

        Schema::table('lotes', function (Blueprint $table): void {
            $table->decimal('costo_adquisicion', 10, 2)->unsigned()->nullable()->after('fecha_caducidad');
            $table->date('fecha_recepcion')->nullable()->after('costo_adquisicion');
            $table->text('observaciones')->nullable()->after('estado');
            $table->text('motivo_cuarentena')->nullable()->after('observaciones');
            $table->dateTime('fecha_cuarentena')->nullable()->after('motivo_cuarentena');
            $table->foreignId('cuarentena_usuario_id')->nullable()->after('fecha_cuarentena')
                ->constrained('usuarios')->nullOnDelete();
            $table->text('observaciones_cuarentena')->nullable()->after('cuarentena_usuario_id');
        });

        Schema::table('movimientos_inventario', function (Blueprint $table): void {
            $table->unsignedInteger('existencia_anterior')->nullable()->after('cantidad');
            $table->unsignedInteger('existencia_posterior')->nullable()->after('existencia_anterior');
        });

        Schema::create('lote_estado_historiales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('estado_anterior', 30);
            $table->string('estado_nuevo', 30);
            $table->string('accion', 40)->index();
            $table->text('motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->dateTime('fecha_hora')->useCurrent()->index();
            $table->timestamps();
        });
    }

    /**
     * Revierte exclusivamente las estructuras agregadas en Fase 4.
     */
    public function down(): void
    {
        Schema::dropIfExists('lote_estado_historiales');

        Schema::table('movimientos_inventario', function (Blueprint $table): void {
            $table->dropColumn(['existencia_anterior', 'existencia_posterior']);
        });

        Schema::table('lotes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cuarentena_usuario_id');
            $table->dropColumn([
                'costo_adquisicion',
                'fecha_recepcion',
                'observaciones',
                'motivo_cuarentena',
                'fecha_cuarentena',
                'observaciones_cuarentena',
            ]);
        });

        Schema::table('recepciones', function (Blueprint $table): void {
            $table->dropUnique(['folio']);
            $table->dropUnique(['token_operacion']);
            $table->dropColumn(['folio', 'token_operacion']);
        });

        Schema::table('compras', function (Blueprint $table): void {
            $table->dropUnique(['folio']);
            $table->dropColumn(['folio', 'observaciones', 'motivo_cancelacion']);
        });
    }
};
