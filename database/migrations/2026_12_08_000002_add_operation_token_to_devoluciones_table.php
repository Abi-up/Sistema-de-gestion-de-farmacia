<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones', function (Blueprint $table): void {
            $table->uuid('token_operacion')->nullable()->unique();
            $table->char('huella_operacion', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('devoluciones', function (Blueprint $table): void {
            $table->dropUnique(['token_operacion']);
            $table->dropColumn(['token_operacion', 'huella_operacion']);
        });
    }
};
