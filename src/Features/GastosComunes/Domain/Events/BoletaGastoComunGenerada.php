<?php

namespace Features\GastosComunes\Domain\Events;

final class BoletaGastoComunGenerada
{
    public function __construct(
        public readonly string $proyectoId,
        public readonly string $unidadPrincipalId,
        public readonly string $unidadIdentificador,
        public readonly string $periodo,
        public readonly string $periodoNombre,
    ) {}
}
