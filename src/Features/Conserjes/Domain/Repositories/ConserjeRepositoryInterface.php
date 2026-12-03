<?php

namespace Features\Conserjes\Domain\Repositories;

use Features\Conserjes\Domain\Entities\Conserje;

interface ConserjeRepositoryInterface
{
    /** @return Conserje[] */
    public function listarPorProyecto(string $proyectoId): array;

    public function buscarPorEmail(string $email): ?Conserje;

    public function existeRut(string $rut): bool;

    public function crearConMembresia(
        string $proyectoId,
        string $nombre,
        string $email,
        string $password,
        string $rut,
    ): Conserje;

    public function vincularExistente(string $proyectoId, string $usuarioId): Conserje;

    public function cambiarEstadoMembresia(
        string $proyectoId,
        string $usuarioId,
        string $estado,
    ): Conserje;

    public function rolMembresia(string $proyectoId, string $usuarioId): ?string;

    public function estadoMembresia(string $proyectoId, string $usuarioId): ?string;
}
