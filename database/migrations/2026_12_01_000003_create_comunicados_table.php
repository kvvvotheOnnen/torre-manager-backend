<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicados', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->string('categoria', 20);
            $table->string('destinatarios', 30);
            $table->string('estado', 20)->default('publicada');
            $table->string('archivo_ruta', 255)->nullable();
            $table->string('archivo_nombre', 150)->nullable();
            $table->string('archivo_mime', 100)->nullable();
            $table->boolean('requiere_confirmacion')->default(true);
            $table->foreignId('autor_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('resuelto_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'tipo', 'estado']);
            $table->index(['proyecto_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicados');
    }
};
