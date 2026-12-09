<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas_bloqueos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('instalacion_extra_id')->constrained('instalaciones_extra')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('motivo', 200);
            $table->boolean('activo')->default(true);
            $table->foreignId('creado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('desbloqueado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('desbloqueado_en')->nullable();
            $table->timestamps();

            $table->index(['instalacion_extra_id', 'fecha']);
            $table->index(['proyecto_id', 'activo']);
            $table->index(['instalacion_extra_id', 'activo', 'fecha']);
        });

        DB::statement(
            "CREATE UNIQUE INDEX reservas_bloqueos_activo_unique
             ON reservas_bloqueos (instalacion_extra_id, fecha)
             WHERE activo = true"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_bloqueos');
    }
};
