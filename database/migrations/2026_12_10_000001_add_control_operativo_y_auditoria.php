<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bitacora', function (Blueprint $table): void {
            $table->unsignedBigInteger('usuario_id')->nullable()->change();
            $table->string('rol_evento', 255)->nullable();
            $table->string('registro_tipo', 80)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('resultado', 30)->default('EXITOSO');
            $table->json('metadatos')->nullable();
        });
        Schema::create('configuraciones', function (Blueprint $table): void {
            $table->string('clave')->primary();
            $table->text('valor');
            $table->timestamps();
        });
        Schema::create('promociones', function (Blueprint $table): void {
            $table->id();
            $table->string('titulo', 150);
            $table->text('descripcion');
            $table->date('desde');
            $table->date('hasta');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::create('caja_turnos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->dateTime('apertura');
            $table->dateTime('cierre')->nullable();
            $table->unsignedBigInteger('fondo_centavos');
            $table->bigInteger('esperado_centavos')->nullable();
            $table->unsignedBigInteger('contado_centavos')->nullable();
            $table->index(['usuario_id', 'cierre']);
            $table->timestamps();
        });
        Schema::create('caja_movimientos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('caja_turno_id')->constrained('caja_turnos')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('venta_id')->nullable()->constrained('ventas')->restrictOnDelete();
            $table->foreignId('devolucion_id')->nullable()->constrained('devoluciones')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->bigInteger('importe_centavos');
            $table->string('motivo', 500);
            $table->timestamps();
            $table->index(['venta_id', 'tipo']);
            $table->unique('devolucion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_movimientos');
        Schema::dropIfExists('caja_turnos');
        Schema::dropIfExists('promociones');
        Schema::dropIfExists('configuraciones');
        Schema::table('bitacora', fn (Blueprint $table) => $table->dropColumn(['rol_evento', 'registro_tipo', 'registro_id', 'resultado', 'metadatos']));
    }
};
