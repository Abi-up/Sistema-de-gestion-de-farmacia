<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea las tablas aditivas para la gestión integral de apartados de clientes (Fase 5).
     */
    public function up(): void
    {
        Schema::create('apartados', function (Blueprint $table): void {
            $table->id();
            $table->string('folio', 40)->unique();
            $table->foreignId('cliente_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('usuario_gestion_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('venta_id')->nullable()->unique()->constrained('ventas')->restrictOnDelete();
            $table->enum('estado', ['VIGENTE', 'CANCELADO', 'VENCIDO', 'ENTREGADO'])->default('VIGENTE')->index();
            $table->dateTime('fecha_apartado')->index();
            $table->dateTime('fecha_vencimiento')->index();
            $table->dateTime('fecha_entrega')->nullable();
            $table->dateTime('fecha_cancelacion')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('politica_precio_aplicada', 50);
            $table->decimal('total_estimado', 10, 2)->unsigned()->default(0.00);
            $table->string('token_operacion', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['cliente_id', 'estado'], 'idx_apartados_cliente_estado');
            $table->index(['estado', 'fecha_vencimiento'], 'idx_apartados_estado_vencimiento');
        });

        Schema::create('detalles_apartado', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('apartado_id')->constrained('apartados')->cascadeOnDelete();
            $table->foreignId('medicamento_id')->constrained('medicamentos')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario_referencia', 10, 2)->unsigned()->nullable();
            $table->decimal('subtotal_referencia', 10, 2)->unsigned()->default(0.00);
            $table->boolean('requiere_receta')->default(false);
            $table->timestamps();

            $table->unique(['apartado_id', 'medicamento_id'], 'uk_apartado_medicamento');
            $table->index(['medicamento_id', 'apartado_id'], 'idx_detalle_apartado_medicamento');
        });

        Schema::create('apartado_estado_historiales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('apartado_id')->constrained('apartados')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('estado_anterior', 30);
            $table->string('estado_nuevo', 30);
            $table->string('accion', 50)->index();
            $table->text('motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->dateTime('fecha_hora')->useCurrent()->index();
            $table->timestamps();
        });
    }

    /**
     * Revierte exclusivamente las tablas creadas en Fase 5.
     */
    public function down(): void
    {
        Schema::dropIfExists('apartado_estado_historiales');
        Schema::dropIfExists('detalles_apartado');
        Schema::dropIfExists('apartados');
    }
};
