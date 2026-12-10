<?php

namespace Features\Reportes\Domain\Contracts;

interface AlmacenReportesInterface
{
    public function guardar(string $ruta, string $contenido): void;

    public function contenido(string $ruta): ?string;

    public function existe(string $ruta): bool;

    public function eliminar(string $ruta): void;

    public function urlTemporal(string $ruta, int $minutos): ?string;
}
