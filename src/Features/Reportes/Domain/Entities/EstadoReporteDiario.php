<?php

namespace Features\Reportes\Domain\Entities;

enum EstadoReporteDiario: string
{
    case Pendiente = 'pendiente';
    case Generado = 'generado';
    case Fallido = 'fallido';
}
