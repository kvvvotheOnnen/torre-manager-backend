<?php

namespace Features\Acceso\Domain\Entities;

final class CambioUnidadHistorial
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(
        private readonly string $id,
        private readonly ?string $usuarioNombre,
        private readonly string $tipo,
        private readonly string $resumen,
        private readonly string $creadoEn,
        private readonly array $datos = [],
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

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return $this->datos;
    }
}
