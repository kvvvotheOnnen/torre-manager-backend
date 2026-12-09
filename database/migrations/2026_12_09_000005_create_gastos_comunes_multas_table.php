<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_multas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->constrained('unidades_principales')->cascadeOnDelete();
            $table->bigInteger('monto');
            $table->string('motivo', 255);
            $table->string('estado', 20)->default('pendiente');
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('eliminada_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('eliminada_at')->nullable();
            $table->timestamp('pagada_at')->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'estado']);
            $table->index(['unidad_principal_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_multas');
    }
};
