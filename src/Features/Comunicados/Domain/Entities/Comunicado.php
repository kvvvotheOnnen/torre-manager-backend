<?php

namespace Features\Comunicados\Domain\Entities;

final class Comunicado
{
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly TipoComunicado $tipo,
        private readonly string $titulo,
        private readonly string $mensaje,
        private readonly CategoriaComunicado $categoria,
        private readonly DestinatariosComunicado $destinatarios,
        private readonly EstadoComunicado $estado,
        private readonly ?string $archivoUrl,
        private readonly ?string $archivoNombre,
        private readonly ?string $archivoMime,
        private readonly bool $requiereConfirmacion,
        private readonly string $autorId,
        private readonly string $autorNombre,
        private readonly ?string $creadoEn,
        private readonly ?string $resueltoEn,
        private readonly ?MetricasLectura $metricas = null,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function tipo(): TipoComunicado
    {
        return $this->tipo;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function mensaje(): string
    {
        return $this->mensaje;
    }

    public function categoria(): CategoriaComunicado
    {
        return $this->categoria;
    }

    public function destinatarios(): DestinatariosComunicado
    {
        return $this->destinatarios;
    }

    public function estado(): EstadoComunicado
    {
        return $this->estado;
    }

    public function archivoUrl(): ?string
    {
        return $this->archivoUrl;
    }

    public function archivoNombre(): ?string
    {
        return $this->archivoNombre;
    }

    public function archivoMime(): ?string
    {
        return $this->archivoMime;
    }

    public function requiereConfirmacion(): bool
    {
        return $this->requiereConfirmacion;
    }

    public function autorId(): string
    {
        return $this->autorId;
    }

    public function autorNombre(): string
    {
        return $this->autorNombre;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    public function resueltoEn(): ?string
    {
        return $this->resueltoEn;
    }

    public function metricas(): ?MetricasLectura
    {
        return $this->metricas;
    }

    public function esAlerta(): bool
    {
        return $this->tipo->esAlerta();
    }
}
