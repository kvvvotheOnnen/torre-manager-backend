<?php

namespace Features\Superadmin\Domain\UseCases;

use Features\Acceso\Domain\Services\PoliticaSeparacionRoles;
use Features\Dashboard\Domain\Entities\ModuloGeneral;
use Features\Dashboard\Domain\Entities\ModuloSistema;
use Features\Superadmin\Domain\Entities\ProyectoDetalle;
use Features\Superadmin\Domain\Entities\TipoCondominio;
use Features\Superadmin\Domain\Exceptions\EmailDuplicadoException;
use Features\Superadmin\Domain\Exceptions\RecursoNoEncontradoException;
use Features\Superadmin\Domain\Repositories\SuperadminRepositoryInterface;
use Features\Superadmin\Domain\Services\NormalizadorEstructuraProyecto;
use Features\Superadmin\Domain\Services\NormalizadorInstalacionesProyecto;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Guarda un paso del asistente de creación de proyecto sobre un borrador.
 * Solo aplica los campos recibidos; permite corregir pasos anteriores.
 */
final class GuardarPasoProyectoUseCase
{
    public function __construct(
        private readonly SuperadminRepositoryInterface $repository,
        private readonly NormalizadorEstructuraProyecto $normalizadorEstructura,
        private readonly NormalizadorInstalacionesProyecto $normalizadorInstalaciones,
        private readonly PoliticaSeparacionRoles $politicaSeparacion,
        private readonly CrearAdministradorUseCase $crearAdministrador,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>|null  $agrupaciones
     * @param  array<int, array<string, mixed>>|null  $clasificaciones
     * @param  array<int, array<string, mixed>>|null  $instalaciones
     * @param  string[]|null  $modulos
     * @param  string[]|null  $modulosDeshabilitados
     * @param  string[]|null  $administradoresIds
     * @param  array<int, array{nombre: string, correo: string, password: string}>|null  $administradoresNuevos
     *
     * @throws InvalidArgumentException
     * @throws RecursoNoEncontradoException
     */
    public function execute(
        string $id,
        ?string $nombre = null,
        ?string $descripcion = null,
        ?string $tipoCondominio = null,
        ?array $agrupaciones = null,
        ?array $clasificaciones = null,
        ?array $instalaciones = null,
        ?array $modulos = null,
        ?array $modulosDeshabilitados = null,
        ?array $administradoresIds = null,
        ?array $administradoresNuevos = null,
        bool $resetEstructura = false,
        bool $finalizar = false,
    ): ProyectoDetalle {
        $actual = $this->repository->buscarProyecto($id);

        if (! $actual->esBorrador()) {
            throw new InvalidArgumentException('El proyecto ya fue finalizado y no admite guardado por pasos.');
        }

        if ($nombre !== null) {
            $nombre = trim($nombre);

            if ($nombre === '') {
                throw new InvalidArgumentException('El nombre del proyecto es obligatorio.');
            }
        }

        if ($descripcion !== null) {
            $descripcion = trim($descripcion);
        }

        $tipo = null;
        if ($tipoCondominio !== null) {
            $tipo = TipoCondominio::tryFrom($tipoCondominio);

            if ($tipo === null) {
                throw new InvalidArgumentException('El tipo de condominio no es válido.');
            }

            if (! $tipo->puedeCrearse()) {
                throw new InvalidArgumentException('El tipo de condominio seleccionado no está disponible para nuevos proyectos.');
            }

            if ($tipo !== $actual->tipoCondominio()) {
                $resetEstructura = true;
            }
        }

        $agrupacionesNormalizadas = null;
        if ($agrupaciones !== null) {
            $tipoParaEstructura = $tipo ?? $actual->tipoCondominio();
            $agrupacionesNormalizadas = $this->normalizadorEstructura->normalizar(
                $tipoParaEstructura,
                $agrupaciones,
            );

            if ($agrupacionesNormalizadas === []) {
                throw new InvalidArgumentException('Debes definir al menos una agrupación para el proyecto.');
            }
        }

        $clasificacionesNormalizadas = null;
        if ($clasificaciones !== null) {
            $clasificacionesNormalizadas = $this->normalizarClasificaciones($clasificaciones);
        }

        $instalacionesNormalizadas = null;
        if ($instalaciones !== null) {
            $instalacionesNormalizadas = $this->normalizadorInstalaciones->normalizar($instalaciones);
        }

        $modulosValidos = null;
        if ($modulos !== null) {
            $modulosValidos = [];
            foreach ($modulos as $modulo) {
                $enum = ModuloSistema::tryFrom((string) $modulo);

                if ($enum === null) {
                    throw new InvalidArgumentException("El módulo '{$modulo}' no es válido.");
                }

                $modulosValidos[] = $enum;
            }
        }

        $administradoresNuevos ??= [];

        if ($administradoresNuevos !== [] && ! $finalizar) {
            throw new InvalidArgumentException('Los administradores nuevos solo se crean al finalizar el proyecto.');
        }

        $administradoresIds = $administradoresIds !== null
            ? array_values(array_unique(array_map('strval', $administradoresIds)))
            : null;

        if ($finalizar
            && $administradoresNuevos === []
            && ($administradoresIds === null || $administradoresIds === [])) {
            $administradoresIds = array_values(array_unique(array_map(
                'strval',
                $actual->administradoresIds(),
            )));
        }

        if ($administradoresIds !== null) {
            if (count($administradoresIds) > 8) {
                throw new InvalidArgumentException('El proyecto no puede tener más de 8 administradores.');
            }

            foreach ($administradoresIds as $administradorId) {
                if (! $this->politicaSeparacion->puedeSerAdministrador((string) $administradorId)) {
                    throw new InvalidArgumentException(
                        'Uno o más administradores no son válidos para la separación de roles.',
                    );
                }
            }
        }

        if ($finalizar) {
            $totalAdministradores = count($administradoresIds ?? []) + count($administradoresNuevos);

            if ($totalAdministradores < 1) {
                throw new InvalidArgumentException('Debes asignar al menos un administrador.');
            }

            if ($totalAdministradores > 8) {
                throw new InvalidArgumentException('El proyecto no puede tener más de 8 administradores.');
            }

            $correosNuevos = [];

            foreach ($administradoresNuevos as $nuevo) {
                $correo = mb_strtolower(trim((string) ($nuevo['correo'] ?? '')));

                if ($correo === '' || isset($correosNuevos[$correo])) {
                    throw new InvalidArgumentException('Los correos de los administradores nuevos deben ser únicos.');
                }

                $correosNuevos[$correo] = true;
            }
        }

        $modulosDeshabilitadosValidos = null;
        if ($modulosDeshabilitados !== null) {
            $modulosDeshabilitadosValidos = [];
            foreach ($modulosDeshabilitados as $modulo) {
                $enum = ModuloGeneral::tryFrom((string) $modulo);

                if ($enum === null) {
                    throw new InvalidArgumentException("El módulo global '{$modulo}' no es válido.");
                }

                $modulosDeshabilitadosValidos[] = $enum->value;
            }
        }

        if ($finalizar) {
            return DB::transaction(function () use (
                $id,
                $nombre,
                $descripcion,
                $tipo,
                $agrupacionesNormalizadas,
                $clasificacionesNormalizadas,
                $instalacionesNormalizadas,
                $modulosValidos,
                $modulosDeshabilitadosValidos,
                $administradoresIds,
                $administradoresNuevos,
                $resetEstructura,
            ): ProyectoDetalle {
                $idsNuevos = [];

                foreach ($administradoresNuevos as $nuevo) {
                    try {
                        $administrador = $this->crearAdministrador->execute(
                            nombre: (string) ($nuevo['nombre'] ?? ''),
                            correo: (string) ($nuevo['correo'] ?? ''),
                            password: (string) ($nuevo['password'] ?? ''),
                            proyectosIds: [$id],
                        );
                    } catch (EmailDuplicadoException $exception) {
                        throw new InvalidArgumentException($exception->getMessage());
                    }

                    $idsNuevos[] = $administrador->id();
                }

                $todosLosAdministradores = array_values(array_unique(array_merge(
                    $administradoresIds ?? [],
                    $idsNuevos,
                )));

                if (count($todosLosAdministradores) < 1 || count($todosLosAdministradores) > 8) {
                    throw new InvalidArgumentException('El proyecto debe tener entre 1 y 8 administradores.');
                }

                $this->repository->guardarPasoProyecto(
                    $id,
                    $nombre,
                    $descripcion,
                    $tipo,
                    $agrupacionesNormalizadas,
                    $clasificacionesNormalizadas,
                    $instalacionesNormalizadas,
                    $modulosValidos,
                    $modulosDeshabilitadosValidos,
                    $todosLosAdministradores,
                    $resetEstructura,
                );

                $conteos = $this->repository->contarDatosProyecto($id);

                if ($conteos['unidades_principales'] < 1) {
                    throw new InvalidArgumentException('Debes definir la estructura del recinto antes de finalizar.');
                }

                if ($conteos['administradores'] < 1) {
                    throw new InvalidArgumentException('Debes asignar al menos un administrador antes de finalizar.');
                }

                if ($conteos['modulos'] < 1) {
                    throw new InvalidArgumentException('Debes habilitar al menos un módulo antes de finalizar.');
                }

                return $this->repository->marcarProyectoCompleto($id);
            });
        }

        $this->repository->guardarPasoProyecto(
            $id,
            $nombre,
            $descripcion,
            $tipo,
            $agrupacionesNormalizadas,
            $clasificacionesNormalizadas,
            $instalacionesNormalizadas,
            $modulosValidos,
            $modulosDeshabilitadosValidos,
            $administradoresIds,
            $resetEstructura,
        );

        return $this->repository->buscarProyecto($id);
    }

    /**
     * @param  array<int, array<string, mixed>>  $clasificaciones
     * @return array<int, array{nombre: string, unidades: array<int, array{agrupacion: string, identificador: string}>}>
     *
     * @throws InvalidArgumentException
     */
    private function normalizarClasificaciones(array $clasificaciones): array
    {
        $normalizadas = [];
        $nombres = [];
        $unidadesUsadas = [];

        foreach ($clasificaciones as $item) {
            $nombre = trim((string) ($item['nombre'] ?? ''));

            if ($nombre === '') {
                throw new InvalidArgumentException('Cada clasificación de unidades debe tener un nombre.');
            }

            if (mb_strlen($nombre) > 100) {
                throw new InvalidArgumentException("El nombre de la clasificación '{$nombre}' supera los 100 caracteres.");
            }

            $clave = mb_strtolower($nombre);

            if (isset($nombres[$clave])) {
                throw new InvalidArgumentException("La clasificación '{$nombre}' está repetida.");
            }

            $nombres[$clave] = true;

            $unidades = [];

            foreach ((array) ($item['unidades'] ?? []) as $unidad) {
                $agrupacion = trim((string) ($unidad['agrupacion'] ?? ''));
                $identificador = trim((string) ($unidad['identificador'] ?? ''));

                if ($agrupacion === '' || $identificador === '') {
                    throw new InvalidArgumentException("Una unidad de la clasificación '{$nombre}' no es válida.");
                }

                $unidadClave = $agrupacion.'|'.$identificador;

                if (isset($unidadesUsadas[$unidadClave])) {
                    throw new InvalidArgumentException(
                        "La unidad '{$identificador}' de '{$agrupacion}' está asignada a más de una clasificación.",
                    );
                }

                $unidadesUsadas[$unidadClave] = true;
                $unidades[] = ['agrupacion' => $agrupacion, 'identificador' => $identificador];
            }

            $normalizadas[] = ['nombre' => $nombre, 'unidades' => $unidades];
        }

        return $normalizadas;
    }
}
