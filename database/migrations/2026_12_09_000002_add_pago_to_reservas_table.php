<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->unsignedBigInteger('monto')->nullable()->after('estado');
            $table->string('estado_pago', 20)->nullable()->after('monto');
            $table->timestamp('pago_expira_en')->nullable()->after('estado_pago');
            $table->timestamp('pagado_en')->nullable()->after('pago_expira_en');
            $table->unsignedBigInteger('precio_referencia')->nullable()->after('pagado_en');

            $table->index(['estado_pago', 'pago_expira_en']);
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table): void {
            $table->dropIndex(['estado_pago', 'pago_expira_en']);
            $table->dropColumn([
                'monto',
                'estado_pago',
                'pago_expira_en',
                'pagado_en',
                'precio_referencia',
            ]);
        });
    }
};
