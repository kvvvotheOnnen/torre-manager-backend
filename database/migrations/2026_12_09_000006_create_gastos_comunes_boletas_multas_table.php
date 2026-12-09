<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_boletas_multas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('boleta_id')->constrained('gastos_comunes_boletas')->cascadeOnDelete();
            $table->foreignId('multa_id')->constrained('gastos_comunes_multas')->cascadeOnDelete();
            $table->bigInteger('monto');
            $table->unsignedSmallInteger('orden_presentacion');
            $table->string('estado', 20)->default('vigente');
            $table->timestamps();

            $table->unique(['boleta_id', 'multa_id']);
            $table->index(['multa_id', 'orden_presentacion']);
            $table->index(['boleta_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_boletas_multas');
    }
};
