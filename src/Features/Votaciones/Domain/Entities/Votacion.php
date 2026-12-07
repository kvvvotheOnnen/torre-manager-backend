<?php

namespace Features\Votaciones\Domain\Entities;

final class Votacion
{
    /**
     * @param  OpcionVotacion[]  $opciones
     * @param  ResultadoOpcion[]|null  $resultados
     */
    public function __construct(
        private readonly string $id,
        private readonly string $proyectoId,
        private readonly string $titulo,
        private readonly string $descripcion,
        private readonly string $fechaInicio,
        private readonly string $fechaFin,
        private readonly EstadoVotacion $estado,
        private readonly array $opciones,
        private readonly ?array $resultados,
        private readonly int $totalVotos,
        private readonly bool $puedeVotar,
        private readonly bool $yaVoto,
        private readonly ?string $miOpcionId,
        private readonly ?string $creadoEn,
    ) {}

    public function id(): string
    {
        return $this->id;
    }

    public function proyectoId(): string
    {
        return $this->proyectoId;
    }

    public function titulo(): string
    {
        return $this->titulo;
    }

    public function descripcion(): string
    {
        return $this->descripcion;
    }

    public function fechaInicio(): string
    {
        return $this->fechaInicio;
    }

    public function fechaFin(): string
    {
        return $this->fechaFin;
    }

    public function estado(): EstadoVotacion
    {
        return $this->estado;
    }

    /** @return OpcionVotacion[] */
    public function opciones(): array
    {
        return $this->opciones;
    }

    /** @return ResultadoOpcion[]|null */
    public function resultados(): ?array
    {
        return $this->resultados;
    }

    public function totalVotos(): int
    {
        return $this->totalVotos;
    }

    public function puedeVotar(): bool
    {
        return $this->puedeVotar;
    }

    public function yaVoto(): bool
    {
        return $this->yaVoto;
    }

    public function miOpcionId(): ?string
    {
        return $this->miOpcionId;
    }

    public function creadoEn(): ?string
    {
        return $this->creadoEn;
    }

    /**
     * Devuelve una copia con el contexto del usuario y la visibilidad de
     * resultados ya resueltos por el caso de uso.
     *
     * @param  ResultadoOpcion[]|null  $resultados
     */
    public function conContexto(
        bool $puedeVotar,
        bool $yaVoto,
        ?string $miOpcionId,
        ?array $resultados,
    ): self {
        return new self(
            id: $this->id,
            proyectoId: $this->proyectoId,
            titulo: $this->titulo,
            descripcion: $this->descripcion,
            fechaInicio: $this->fechaInicio,
            fechaFin: $this->fechaFin,
            estado: $this->estado,
            opciones: $this->opciones,
            resultados: $resultados,
            totalVotos: $this->totalVotos,
            puedeVotar: $puedeVotar,
            yaVoto: $yaVoto,
            miOpcionId: $miOpcionId,
            creadoEn: $this->creadoEn,
        );
    }
}
