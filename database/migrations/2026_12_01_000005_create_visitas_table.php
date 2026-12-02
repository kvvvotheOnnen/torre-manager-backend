<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->constrained('unidades_principales')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('creado_por')->constrained('usuarios')->cascadeOnDelete();
            $table->string('origen', 20)->default('residente')->index();
            $table->string('nombre_visitante', 120);
            $table->string('documento', 40)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->unsignedSmallInteger('cantidad_personas')->default(1);
            $table->date('fecha')->index();
            $table->time('hora_desde');
            $table->time('hora_hasta');
            $table->boolean('requiere_estacionamiento')->default(false);
            $table->string('patente', 12)->nullable()->index();
            $table->string('notas', 300)->nullable();
            $table->string('estado', 20)->default('autorizada')->index();
            $table->timestamps();

            $table->index(['proyecto_id', 'fecha', 'estado']);
            $table->index(['unidad_principal_id', 'fecha']);
            $table->index(['usuario_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas');
    }
};
