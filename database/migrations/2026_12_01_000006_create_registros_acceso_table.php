<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_acceso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('visita_id')->nullable()->constrained('visitas')->nullOnDelete();
            $table->foreignId('unidad_principal_id')->nullable()->constrained('unidades_principales')->nullOnDelete();
            $table->foreignId('usuario_residente_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('tipo_persona', 20)->index();
            $table->string('nombre', 120);
            $table->string('documento', 40)->nullable();
            $table->string('tipo_movimiento', 10)->index();
            $table->foreignId('registro_entrada_id')->nullable()->constrained('registros_acceso')->nullOnDelete();
            $table->timestamp('ocurrido_at');
            $table->foreignId('registrado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('observaciones', 300)->nullable();
            $table->timestamps();

            $table->unique('registro_entrada_id');
            $table->index(['proyecto_id', 'ocurrido_at']);
            $table->index(['visita_id', 'tipo_movimiento']);
            $table->index(['unidad_principal_id', 'ocurrido_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_acceso');
    }
};
