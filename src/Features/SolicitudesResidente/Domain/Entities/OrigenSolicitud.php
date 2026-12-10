<?php

namespace Features\SolicitudesResidente\Domain\Entities;

enum OrigenSolicitud: string
{
    case Autoregistro = 'autoregistro';
    /** Solicitud de unidad adicional hecha por un propietario ya registrado. */
    case Propietario = 'propietario';
    case Conserje = 'conserje';
    case Administrador = 'administrador';
    case Importacion = 'importacion';
    case Seeder = 'seeder';
}
