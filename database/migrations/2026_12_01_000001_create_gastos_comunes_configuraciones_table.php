<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_configuraciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->unique()->constrained('proyectos')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_generacion')->default(1);
            $table->decimal('tasa_fondo_reserva', 6, 4)->default(0);
            $table->decimal('tasa_interes_mora', 6, 4)->default(0);
            $table->decimal('tarifa_m3_agua_caliente', 12, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_configuraciones');
    }
};
