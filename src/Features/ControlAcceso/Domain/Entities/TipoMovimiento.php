<?php

namespace Features\ControlAcceso\Domain\Entities;

enum TipoMovimiento: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';
}
