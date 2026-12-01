<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_boletas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periodo_id')->constrained('gastos_comunes_periodos')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->constrained('unidades_principales')->cascadeOnDelete();
            $table->foreignId('clasificacion_id')
                ->nullable()
                ->constrained('clasificaciones_unidad')
                ->nullOnDelete();
            $table->string('clasificacion_nombre')->nullable();
            $table->decimal('alicuota', 10, 8)->default(0);
            $table->bigInteger('cobro_ordinario')->default(0);
            $table->bigInteger('cobro_extraordinario')->default(0);
            $table->bigInteger('cobro_fondo_reserva')->default(0);
            $table->decimal('consumo_m3', 10, 2)->default(0);
            $table->bigInteger('cobro_consumo')->default(0);
            $table->bigInteger('monto_uso_instalaciones')->default(0);
            $table->bigInteger('monto_multas')->default(0);
            $table->json('detalle_multas')->nullable();
            $table->bigInteger('saldo_anterior')->default(0);
            $table->bigInteger('interes_mora')->default(0);
            $table->bigInteger('total_mes')->default(0);
            $table->bigInteger('total_a_pagar')->default(0);
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();

            $table->unique(['periodo_id', 'unidad_principal_id']);
            $table->index(['unidad_principal_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_boletas');
    }
};
