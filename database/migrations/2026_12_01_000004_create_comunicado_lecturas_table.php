<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicado_lecturas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comunicado_id')->constrained('comunicados')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('unidad_principal_id')->constrained('unidades_principales')->cascadeOnDelete();
            $table->timestamp('leido_en');
            $table->timestamps();

            $table->unique(['comunicado_id', 'unidad_principal_id']);
            $table->index(['comunicado_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicado_lecturas');
    }
};
