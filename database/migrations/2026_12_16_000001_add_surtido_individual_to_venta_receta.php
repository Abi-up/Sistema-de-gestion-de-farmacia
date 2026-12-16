<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venta_receta', function (Blueprint $table): void {
            $table->json('surtido')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('venta_receta', function (Blueprint $table): void {
            $table->dropColumn('surtido');
        });
    }
};
