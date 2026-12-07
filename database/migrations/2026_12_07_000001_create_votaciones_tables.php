<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->text('descripcion');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->index(['proyecto_id', 'fecha_inicio', 'fecha_fin']);
        });

        Schema::create('votacion_opciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('votacion_id')->constrained('votaciones')->cascadeOnDelete();
            $table->string('etiqueta', 80);
            $table->unsignedTinyInteger('orden');
            $table->timestamps();

            $table->unique(['votacion_id', 'orden']);
            $table->unique(['votacion_id', 'etiqueta']);
        });

        Schema::create('votacion_votos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('votacion_id')->constrained('votaciones')->cascadeOnDelete();
            $table->foreignId('opcion_id')->constrained('votacion_opciones')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['votacion_id', 'usuario_id']);
            $table->index('opcion_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votacion_votos');
        Schema::dropIfExists('votacion_opciones');
        Schema::dropIfExists('votaciones');
    }
};
