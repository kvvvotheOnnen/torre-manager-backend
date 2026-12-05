<?php

namespace Features\Empleados\Domain\Entities;

enum TipoAccionEmpleado: string
{
    case Creado = 'creado';
    case SueldoActualizado = 'sueldo_actualizado';
    case Eliminado = 'eliminado';
}
