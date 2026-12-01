<?php

namespace Features\GastosComunes\Domain\Entities;

final class CambioGastoComun
{
    /**
     * @param  CambioCampoGastoComun[]  $cambios
     */
    public function __construct(
        private readonly string $id,
        private readonly ?string $usuarioNombre,
        private readonly string $tipo,
        private readonly string $resumen,
        private readonly string $creadoEn,
        private readonly array $cambios = [],
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function usuarioNombre(): ?string
    {
        return $this->usuarioNombre;
    }

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function resumen(): string
    {
        return $this->resumen;
    }

    public function creadoEn(): string
    {
        return $this->creadoEn;
    }

    /** @return CambioCampoGastoComun[] */
    public function cambios(): array
    {
        return $this->cambios;
    }
}
