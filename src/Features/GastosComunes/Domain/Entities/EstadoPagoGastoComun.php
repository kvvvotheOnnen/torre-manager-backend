<?php

namespace Features\GastosComunes\Domain\Entities;

enum EstadoPagoGastoComun: string
{
    case Iniciado = 'iniciado';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Cancelado = 'cancelado';
}
