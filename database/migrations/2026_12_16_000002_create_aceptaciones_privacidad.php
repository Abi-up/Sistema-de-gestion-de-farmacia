<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aceptaciones_privacidad', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('version', 64);
            $table->char('huella_aviso', 64);
            $table->timestamp('aceptado_en');
            $table->unique(['usuario_id', 'version']);
        });
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->boolean('privacidad_pendiente')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', fn (Blueprint $table) => $table->dropColumn('privacidad_pendiente'));
        Schema::dropIfExists('aceptaciones_privacidad');
    }
};
