<?php

namespace Features\ControlAcceso\Domain\Entities;

enum OrigenVisita: string
{
    case Residente = 'residente';
    case Conserje = 'conserje';
}
