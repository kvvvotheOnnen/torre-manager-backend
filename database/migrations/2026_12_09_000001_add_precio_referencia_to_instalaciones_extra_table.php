<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones_extra', function (Blueprint $table): void {
            $table->unsignedBigInteger('precio_referencia')->default(0)->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones_extra', function (Blueprint $table): void {
            $table->dropColumn('precio_referencia');
        });
    }
};
