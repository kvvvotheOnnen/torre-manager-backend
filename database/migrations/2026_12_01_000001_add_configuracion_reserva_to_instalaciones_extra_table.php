<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones_extra', function (Blueprint $table): void {
            $table->string('imagen')->nullable()->after('descripcion');
            $table->boolean('reservable')->default(true)->after('imagen');
            $table->boolean('requiere_aprobacion')->default(true)->after('reservable');
            $table->unsignedSmallInteger('dias_anticipacion')->default(30)->after('requiere_aprobacion');
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones_extra', function (Blueprint $table): void {
            $table->dropColumn([
                'imagen',
                'reservable',
                'requiere_aprobacion',
                'dias_anticipacion',
            ]);
        });
    }
};
