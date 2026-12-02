<?php

namespace Features\Comunicados\Domain\Events;

use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;

final readonly class ComunicadoPublicado
{
    public function __construct(
        public string $comunicadoId,
        public string $proyectoId,
        public TipoComunicado $tipo,
        public string $titulo,
        public DestinatariosComunicado $destinatarios,
        public string $autorId,
    ) {}
}
