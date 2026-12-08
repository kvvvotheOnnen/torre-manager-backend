<?php

namespace Features\Dashboard\Domain\Entities;

enum EstadoVisualVotacion: string
{
    case Vigente = 'vigente';
    case PorCaducar = 'por_caducar';
    case Finalizada = 'finalizada';
}
