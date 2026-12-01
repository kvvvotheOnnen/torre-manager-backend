<?php

namespace Features\GastosComunes\Domain\Entities;

enum EstadoPeriodoGastoComun: string
{
    case Borrador = 'borrador';
    case Generado = 'generado';
}
