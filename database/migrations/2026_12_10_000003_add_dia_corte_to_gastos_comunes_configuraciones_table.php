<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Día del mes en que cierra el período de gasto común. El período de un
     * mes va desde el día de corte del mes anterior hasta el día previo al
     * corte del mes elegido (p. ej. enero = 27/12 al 26/01).
     */
    public function up(): void
    {
        Schema::table('gastos_comunes_configuraciones', function (Blueprint $table): void {
            $table->unsignedTinyInteger('dia_corte')->default(27)->after('dia_generacion');
        });
    }

    public function down(): void
    {
        Schema::table('gastos_comunes_configuraciones', function (Blueprint $table): void {
            $table->dropColumn('dia_corte');
        });
    }
};
