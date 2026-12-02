<?php

namespace Features\GastosComunes\Domain\Entities;

enum EstadoBoletaGastoComun: string
{
    case Pendiente = 'pendiente';
    case Pagada = 'pagada';
}
