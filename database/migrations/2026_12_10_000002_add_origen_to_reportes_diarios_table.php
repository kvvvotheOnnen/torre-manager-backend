<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reportes_diarios', function (Blueprint $table): void {
            $table->string('origen', 20)->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('reportes_diarios', function (Blueprint $table): void {
            $table->dropColumn('origen');
        });
    }
};
