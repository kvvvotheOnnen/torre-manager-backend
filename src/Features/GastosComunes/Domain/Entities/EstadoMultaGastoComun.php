<?php

namespace Features\GastosComunes\Domain\Entities;

enum EstadoMultaGastoComun: string
{
    case Pendiente = 'pendiente';
    case Pagada = 'pagada';
    case Eliminada = 'eliminada';
}
