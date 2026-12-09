<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE gastos_comunes_multas
             ADD CONSTRAINT gastos_comunes_multas_monto_range_check
             CHECK (monto >= 100 AND monto <= 10000000)'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'ALTER TABLE gastos_comunes_multas
             DROP CONSTRAINT IF EXISTS gastos_comunes_multas_monto_range_check'
        );
    }
};
