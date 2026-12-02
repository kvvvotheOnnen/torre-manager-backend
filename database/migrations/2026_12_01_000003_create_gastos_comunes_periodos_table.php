<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_periodos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->string('periodo', 7);
            $table->bigInteger('total_gastos_ordinarios')->default(0);
            $table->bigInteger('total_gastos_extraordinarios')->default(0);
            $table->decimal('tasa_fondo_reserva', 6, 4)->default(0);
            $table->decimal('tasa_interes_mora', 6, 4)->default(0);
            $table->decimal('tarifa_m3_agua_caliente', 12, 2)->default(0);
            $table->string('estado', 20)->default('borrador');
            $table->timestamp('generado_at')->nullable();
            $table->foreignId('generado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->unique(['proyecto_id', 'periodo']);
            $table->index(['proyecto_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_periodos');
    }
};
