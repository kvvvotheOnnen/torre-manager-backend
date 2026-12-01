<?php

namespace Features\GastosComunes\Domain\Entities;

enum TipoCambioGastoComun: string
{
    case Configuracion = 'configuracion';
    case Periodo = 'periodo';
}
