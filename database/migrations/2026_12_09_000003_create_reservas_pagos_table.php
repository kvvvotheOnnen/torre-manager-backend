<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas_pagos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('buy_order', 26)->unique();
            $table->string('session_id', 61);
            $table->string('token_ws', 64)->nullable()->unique();
            $table->string('url_webpay', 255)->nullable();
            $table->bigInteger('monto');
            $table->string('estado', 20)->default('iniciado');
            $table->integer('response_code')->nullable();
            $table->string('estado_transbank', 30)->nullable();
            $table->string('authorization_code', 10)->nullable();
            $table->string('payment_type_code', 5)->nullable();
            $table->integer('installments_number')->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('vci', 10)->nullable();
            $table->timestamp('transaccion_en')->nullable();
            $table->timestamp('pagado_en')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'estado']);
            $table->index(['reserva_id', 'estado']);
            $table->index('created_at');
        });

        DB::statement(
            "CREATE UNIQUE INDEX reservas_pagos_aprobado_reserva_unique
             ON reservas_pagos (reserva_id)
             WHERE estado = 'aprobado'"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_pagos');
    }
};
