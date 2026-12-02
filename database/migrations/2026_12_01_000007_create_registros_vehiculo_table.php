<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_vehiculo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->nullable()->constrained('unidades_principales')->nullOnDelete();
            $table->foreignId('visita_id')->nullable()->constrained('visitas')->nullOnDelete();
            $table->foreignId('registro_acceso_id')->nullable()->constrained('registros_acceso')->nullOnDelete();
            $table->foreignId('estacionamiento_id')->nullable()->constrained('unidades_accesorias')->nullOnDelete();
            $table->string('patente', 12)->index();
            $table->string('tipo_vehiculo', 20)->index();
            $table->timestamp('entrada_en');
            $table->timestamp('salida_en')->nullable();
            $table->timestamp('vigencia_hasta')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('observaciones', 300)->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'entrada_en']);
            $table->index(['visita_id', 'salida_en']);
        });

        // Un estacionamiento solo puede tener un vehículo dentro a la vez.
        DB::statement(
            'CREATE UNIQUE INDEX registros_vehiculo_estacionamiento_abierto_unique
             ON registros_vehiculo (estacionamiento_id)
             WHERE salida_en IS NULL AND estacionamiento_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_vehiculo');
    }
};
