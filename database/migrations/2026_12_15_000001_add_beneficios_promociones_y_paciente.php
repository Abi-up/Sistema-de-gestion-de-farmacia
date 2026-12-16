<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promociones', function (Blueprint $table): void {
            $table->string('tipo_beneficio', 20)->nullable();
            $table->decimal('valor_beneficio', 10, 2)->nullable();
            $table->unsignedInteger('cantidad_minima')->default(1);
        });
        Schema::create('promocion_medicamento', function (Blueprint $table): void {
            $table->foreignId('promocion_id')->constrained('promociones')->restrictOnDelete();
            $table->foreignId('medicamento_id')->constrained('medicamentos')->restrictOnDelete();
            $table->primary(['promocion_id', 'medicamento_id']);
        });
        Schema::table('detalles_venta', function (Blueprint $table): void {
            $table->foreignId('promocion_id')->nullable()->constrained('promociones')->restrictOnDelete();
            $table->json('promocion_aplicada')->nullable();
        });
        Schema::table('recetas', function (Blueprint $table): void {
            $table->string('paciente', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('recetas', fn (Blueprint $table) => $table->dropColumn('paciente'));
        Schema::table('detalles_venta', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('promocion_id');
            $table->dropColumn('promocion_aplicada');
        });
        Schema::dropIfExists('promocion_medicamento');
        Schema::table('promociones', fn (Blueprint $table) => $table->dropColumn(['tipo_beneficio', 'valor_beneficio', 'cantidad_minima']));
    }
};
