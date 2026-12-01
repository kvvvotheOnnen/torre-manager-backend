<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_comunes_tarifas_clasificacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('configuracion_id')
                ->constrained('gastos_comunes_configuraciones')
                ->cascadeOnDelete();
            $table->foreignId('clasificacion_id')
                ->nullable()
                ->constrained('clasificaciones_unidad')
                ->nullOnDelete();
            $table->decimal('alicuota', 10, 8)->default(0);
            $table->timestamps();

            $table->index(['configuracion_id', 'clasificacion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_comunes_tarifas_clasificacion');
    }
};
