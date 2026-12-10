<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_diarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('estado', 20)->default('pendiente');
            $table->string('ruta')->nullable();
            $table->unsignedBigInteger('tamano')->nullable();
            $table->timestamp('generado_at')->nullable();
            $table->text('error')->nullable();
            $table->json('datos')->nullable();
            $table->timestamps();

            $table->unique(['proyecto_id', 'fecha']);
            $table->index(['proyecto_id', 'fecha', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_diarios');
    }
};
