<?php

namespace Features\Acceso\Domain\Repositories;

use Features\Acceso\Domain\Entities\ResumenUnidadesActivas;
use Features\Acceso\Domain\Entities\TipoVinculo;
use Features\Acceso\Domain\Entities\UnidadConOcupantesActivos;
use Features\Acceso\Domain\Entities\UnidadContexto;
use Features\Acceso\Domain\Entities\VinculoUnidad;

interface VinculoUnidadRepositoryInterface
{
    /** @return VinculoUnidad[] */
    public function listarPorUsuario(string $usuarioId, ?string $proyectoId = null): array;

    /** @return VinculoUnidad[] */
    public function listarPorUnidad(string $unidadPrincipalId): array;

    /**
     * IDs de los usuarios con vínculo actual en la unidad.
     *
     * @return string[]
     */
    public function usuariosActualesDeUnidad(string $unidadPrincipalId): array;

    public function crear(
        string $unidadPrincipalId,
        string $usuarioId,
        TipoVinculo $tipo,
        string $fechaInicio,
        ?string $fechaFin = null,
    ): VinculoUnidad;

    public function cerrar(string $vinculoId, string $fechaFin): VinculoUnidad;

    /** Cierra vínculos activos del tipo indicado; devuelve cuántos cerró. */
    public function cerrarActivosDeTipo(string $unidadPrincipalId, TipoVinculo $tipo, string $fechaFin): int;

    public function obtener(string $vinculoId): ?VinculoUnidad;

    public function unidadPerteneceAProyecto(string $unidadPrincipalId, string $proyectoId): bool;

    public function sincronizarOcupanteLegacy(string $unidadPrincipalId, ?string $usuarioId): void;

    public function propietarioActual(string $unidadPrincipalId): ?VinculoUnidad;

    public function ocupanteActual(string $unidadPrincipalId): ?VinculoUnidad;

    public function esPropietarioActual(string $unidadPrincipalId, string $usuarioId): bool;

    public function esOcupanteActual(string $unidadPrincipalId, string $usuarioId): bool;

    /** Indica si el usuario es propietario actual de al menos una unidad. */
    public function esPropietarioDeAlgunaUnidad(string $usuarioId): bool;

    /**
     * Indica si la unidad puede solicitarse con el tipo de vínculo indicado:
     * propietario → sin propietario actual; arrendatario → sin ocupación actual.
     * Cualquier otro tipo se considera no disponible.
     */
    public function estaDisponiblePara(string $unidadPrincipalId, TipoVinculo $tipo): bool;

    /**
     * IDs de las unidades del proyecto disponibles para el tipo de vínculo,
     * con el mismo criterio que estaDisponiblePara().
     *
     * @return string[]
     */
    public function idsUnidadesDisponibles(string $proyectoId, TipoVinculo $tipo): array;

    /** Indica si el usuario tiene algún vínculo actual con una unidad. */
    public function tieneVinculosActivos(string $usuarioId): bool;

    /** Indica si el usuario es el ocupante legado de alguna unidad. */
    public function tieneResidenteLegacy(string $usuarioId): bool;

    /** Contexto de una unidad con su proyecto y ocupantes actuales. */
    public function contextoUnidad(string $unidadPrincipalId): ?UnidadContexto;

    /**
     * Contextos de todas las unidades, opcionalmente acotados a proyectos.
     *
     * `null` significa todos los proyectos (uso exclusivo de superadmin).
     *
     * @param  int[]|null  $proyectoIds
     * @return UnidadContexto[]
     */
    public function contextosDeUnidades(?array $proyectoIds = null): array;

    public function obtenerResumenUnidadesActivas(string $proyectoId): ResumenUnidadesActivas;

    /**
     * Vínculos de ocupación activos de todas las unidades del proyecto.
     *
     * @return VinculoUnidad[]
     */
    public function listarOcupacionesActivasPorProyecto(
        string $proyectoId,
        ?string $busqueda = null,
    ): array;

    /**
     * Unidades del proyecto con sus ocupantes activos.
     *
     * @return UnidadConOcupantesActivos[]
     */
    public function unidadesConOcupantesActivos(
        string $proyectoId,
        ?string $busqueda = null,
    ): array;

    public function tieneOcupacionActiva(string $unidadPrincipalId): bool;

    public function tieneVinculoActivoEnUnidad(string $unidadPrincipalId): bool;

    /** Indica si el usuario arrienda hoy alguna unidad distinta de la indicada. */
    public function tieneArriendoActivoFueraDe(string $usuarioId, string $unidadPrincipalId): bool;

    /**
     * Bloquea la fila de la unidad dentro de la transacción actual.
     */
    public function bloquearUnidad(string $unidadPrincipalId, string $proyectoId): bool;

    /**
     * Cierra todos los vínculos de ocupación activos de una unidad.
     *
     * @return VinculoUnidad[] vínculos que fueron cerrados
     */
    public function cerrarOcupacionesActivasDeUnidad(
        string $unidadPrincipalId,
        string $fechaFin,
    ): array;

    /**
     * Recalcula el ocupante legacy de la unidad a partir de sus vínculos
     * de ocupación activos.
     */
    public function resincronizarOcupanteLegacy(string $unidadPrincipalId): void;
}
