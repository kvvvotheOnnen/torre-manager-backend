<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('archivos:limpiar-huerfanos')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('paquetes:recordar')
    ->dailyAt('08:00')
    ->withoutOverlapping();

Schedule::command('gastos:generar-boletas')
    ->dailyAt('08:00')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

Schedule::command('reservas:expirar-pagos')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('sanctum:prune-expired --hours=24')
    ->dailyAt('03:30')
    ->withoutOverlapping();

Schedule::command('reportes:generar-diario')
    ->dailyAt('00:10')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

// Pagos de gastos comunes: diario de ayer y, el día de corte, el mensual.
Schedule::command('reportes:generar-pagos-gastos-comunes')
    ->dailyAt('00:20')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

// Historial de paquetería: diario de ayer y, el día 1, el mes anterior.
Schedule::command('reportes:generar-historial-paqueteria')
    ->dailyAt('00:30')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

// Historial del quincho (reservas): diario de ayer y, el día 1, el mes anterior.
Schedule::command('reportes:generar-historial-quincho')
    ->dailyAt('00:40')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

// Historial de cambios de unidad: diario de ayer y, el día 1, el mes anterior.
Schedule::command('reportes:generar-historial-cambio-unidad')
    ->dailyAt('00:50')
    ->timezone('America/Santiago')
    ->withoutOverlapping();

// Historial de solicitudes de residente: diario de ayer y, el día 1, el mes anterior.
Schedule::command('reportes:generar-historial-solicitudes-residente')
    ->dailyAt('01:00')
    ->timezone('America/Santiago')
    ->withoutOverlapping();
