<?php

namespace Features\Comunicados\Domain\Repositories;

use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\TipoComunicado;

interface ComunicadosRepositoryInterface
{
    /**
     * @return Comunicado[]
     */
    public function listar(
        string $proyectoId,
        string $usuarioId,
        bool $esGestor,
        ?TipoComunicado $tipo = null,
        ?EstadoComunicado $estado = null,
        ?CategoriaComunicado $categoria = null,
        bool $incluirMetricas = false,
    ): array;

    public function obtener(
        string $id,
        string $proyectoId,
        string $usuarioId,
        bool $esGestor,
        bool $incluirMetricas = false,
    ): Comunicado;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Comunicado;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(
        string $id,
        string $proyectoId,
        array $datos,
        bool $incluirMetricas = false,
    ): Comunicado;

    public function eliminar(string $id, string $proyectoId): void;

    /**
     * Registra la lectura automática del usuario para las noticias indicadas.
     *
     * @param  string[]  $comunicadoIds
     */
    public function registrarLecturas(array $comunicadoIds, string $usuarioId, string $proyectoId): void;

    /**
     * @return string[]
     */
    public function usuariosDestinatarios(
        string $proyectoId,
        DestinatariosComunicado $destinatarios,
        ?string $excluirUsuarioId = null,
    ): array;
}
