<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presentaciones', function (Blueprint $table): void {
            $table->boolean('activo')->default(true)->index();
        });
        Schema::table('medicamentos', function (Blueprint $table): void {
            $table->string('principio_activo', 150)->nullable()->index();
            $table->text('descripcion')->nullable();
            $table->decimal('precio_venta', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medicamentos', function (Blueprint $table): void {
            $table->dropColumn(['principio_activo', 'descripcion', 'precio_venta']);
        });
        Schema::table('presentaciones', function (Blueprint $table): void {
            $table->dropColumn('activo');
        });
    }
};
