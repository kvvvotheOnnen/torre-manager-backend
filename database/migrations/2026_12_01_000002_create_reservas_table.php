<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('instalacion_extra_id')->constrained('instalaciones_extra')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->constrained('unidades_principales')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->date('fecha');
            $table->unsignedSmallInteger('cantidad_personas')->default(1);
            $table->string('motivo', 300);
            $table->string('nombre_responsable', 120);
            $table->boolean('acepta_terminos')->default(false);
            $table->string('terminos_version', 20);
            $table->string('estado', 20)->index();
            $table->string('motivo_rechazo', 200)->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('decidido_en')->nullable();
            $table->timestamps();

            $table->index(['instalacion_extra_id', 'fecha', 'estado']);
            $table->index(['proyecto_id', 'fecha', 'estado']);
            $table->index(['usuario_id', 'fecha']);
        });

        // Solo puede existir una reserva activa por espacio y día. Las rechazadas
        // y canceladas quedan en el historial sin bloquear el calendario.
        DB::statement(
            "CREATE UNIQUE INDEX reservas_espacio_fecha_activa_unique
             ON reservas (instalacion_extra_id, fecha)
             WHERE estado IN ('pendiente', 'aprobada')"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
