<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->string('nombre_completo', 255);
            $table->string('rut', 12);
            $table->string('telefono', 30);
            $table->string('telefono_emergencia', 30);
            $table->bigInteger('sueldo_bruto')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->unique(['proyecto_id', 'rut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
