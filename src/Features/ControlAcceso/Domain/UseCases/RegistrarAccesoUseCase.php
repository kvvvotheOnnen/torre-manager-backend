<?php

namespace Features\ControlAcceso\Domain\UseCases;

use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\ControlAcceso\Domain\Entities\EstadoVisita;
use Features\ControlAcceso\Domain\Entities\OrigenVisita;
use Features\ControlAcceso\Domain\Entities\RegistroAcceso;
use Features\ControlAcceso\Domain\Entities\TipoMovimiento;
use Features\ControlAcceso\Domain\Entities\TipoPersona;
use Features\ControlAcceso\Domain\Entities\TipoVehiculo;
use Features\ControlAcceso\Domain\Entities\Visita;
use Features\ControlAcceso\Domain\Exceptions\AccesoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\AccionControlAccesoNoPermitidaException;
use Features\ControlAcceso\Domain\Exceptions\ControlAccesoInvalidoException;
use Features\ControlAcceso\Domain\Exceptions\EstacionamientoNoDisponibleException;
use Features\ControlAcceso\Domain\Exceptions\VisitaNoEncontradaException;
use Features\ControlAcceso\Domain\Repositories\ControlAccesoRepositoryInterface;
use Features\ControlAcceso\Domain\Services\EstacionamientoService;
use Features\ControlAcceso\Domain\Services\VigenciaVisitaService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class RegistrarAccesoUseCase
{
    public function __construct(
        private readonly ControlAccesoRepositoryInterface $repositorio,
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly VigenciaVisitaService $vigencias,
        private readonly EstacionamientoService $estacionamientos,
    ) {}

    public function execute(
        string $proyectoId,
        string $registradoPorId,
        TipoPersona $tipoPersona,
        ?string $visitaId,
        ?string $unidadPrincipalId,
        ?string $usuarioResidenteId,
        string $nombre,
        ?string $documento,
        ?string $patente,
        bool $usarEstacionamiento,
        ?string $estacionamientoId,
        ?string $observaciones,
    ): RegistroAcceso {
        $configuracion = $this->repositorio->obtenerConfiguracion($proyectoId);
        $esVisita = $tipoPersona === TipoPersona::Visita;
        $visita = null;
        $datosVisitaEspontanea = null;

        if ($esVisita) {
            if ($visitaId !== null) {
                $visita = $this->repositorio->obtenerVisita($visitaId, $proyectoId);

                if ($visita === null) {
                    throw VisitaNoEncontradaException::porqueNoExiste();
                }

                $this->vigencias->validarAccesoVisita($visita, $configuracion);

                if ($this->repositorio->obtenerEntradaAbiertaDeVisita($visitaId) !== null) {
                    throw AccesoNoDisponibleException::porqueYaEstaDentro();
                }

                $unidadPrincipalId = $visita->unidadPrincipalId();
                $nombre = $this->nombre($nombre, $visita->nombreVisitante());
                $documento ??= $visita->documento();
                $patente ??= $visita->patente();
            } else {
                if ($unidadPrincipalId === null) {
                    throw ControlAccesoInvalidoException::porque('Debes indicar la unidad de destino.');
                }

                if (! $this->vinculos->unidadPerteneceAProyecto($unidadPrincipalId, $proyectoId)) {
                    throw ControlAccesoInvalidoException::porque('La unidad no pertenece al proyecto.');
                }

                $nombre = trim($nombre);

                if ($nombre === '') {
                    throw ControlAccesoInvalidoException::porque('Debes indicar el nombre del visitante.');
                }

                $ahora = $this->vigencias->ahoraLocal($configuracion);
                $datosVisitaEspontanea = [
                    'proyecto_id' => $proyectoId,
                    'unidad_principal_id' => $unidadPrincipalId,
                    'usuario_id' => null,
                    'creado_por' => $registradoPorId,
                    'origen' => OrigenVisita::Conserje->value,
                    'nombre_visitante' => $nombre,
                    'documento' => $this->limpiarOpcional($documento),
                    'telefono' => null,
                    'cantidad_personas' => 1,
                    'fecha' => $ahora->format('Y-m-d'),
                    'hora_desde' => $ahora->format('H:i'),
                    'hora_hasta' => $this->vigencias->horaHastaVisitaEspontanea($configuracion),
                    'requiere_estacionamiento' => $usarEstacionamiento,
                    'patente' => $this->patente($patente),
                    'notas' => null,
                    'estado' => EstadoVisita::EnCurso->value,
                ];
            }
        } else {
            if ($unidadPrincipalId === null) {
                throw ControlAccesoInvalidoException::porque('Debes indicar la unidad.');
            }

            if (! $this->vinculos->unidadPerteneceAProyecto($unidadPrincipalId, $proyectoId)) {
                throw ControlAccesoInvalidoException::porque('La unidad no pertenece al proyecto.');
            }

            if (in_array($tipoPersona, [
                TipoPersona::Propietario,
                TipoPersona::Arrendatario,
                TipoPersona::Residente,
                TipoPersona::Familiar,
            ], true)) {
                if ($usuarioResidenteId === null) {
                    throw ControlAccesoInvalidoException::porque('Debes indicar el residente que ingresa.');
                }

                if (! $this->vinculos->esPropietarioActual($unidadPrincipalId, $usuarioResidenteId)
                    && ! $this->vinculos->esOcupanteActual($unidadPrincipalId, $usuarioResidenteId)) {
                    throw AccionControlAccesoNoPermitidaException::porqueNoHabitaLaUnidad();
                }
            }

            $nombre = trim($nombre);

            if ($nombre === '') {
                throw ControlAccesoInvalidoException::porque('Debes indicar el nombre de la persona.');
            }
        }

        if ($usarEstacionamiento && $this->limpiarOpcional($patente) === null) {
            throw ControlAccesoInvalidoException::porque('Debes indicar la patente para usar estacionamiento.');
        }

        if ($esVisita && $usarEstacionamiento && ! $this->vigencias->puedeUsarEstacionamientoVisita($configuracion)) {
            throw EstacionamientoNoDisponibleException::porqueFueraDeHorario(
                $configuracion->horaLimiteEstacionamientoVisita(),
            );
        }

        try {
            return DB::transaction(function () use (
                $proyectoId,
                $registradoPorId,
                $tipoPersona,
                $esVisita,
                &$visita,
                $datosVisitaEspontanea,
                $unidadPrincipalId,
                $usuarioResidenteId,
                $nombre,
                $documento,
                $patente,
                $usarEstacionamiento,
                $estacionamientoId,
                $observaciones,
                $configuracion,
            ): RegistroAcceso {
                if ($esVisita && $visita === null && $datosVisitaEspontanea !== null) {
                    $visita = $this->repositorio->crearVisita($datosVisitaEspontanea);
                }

                $estacionamiento = null;
                $vigenciaHasta = null;

                if ($this->limpiarOpcional($patente) !== null) {
                    if ($usarEstacionamiento && $esVisita && $visita !== null) {
                        $estacionamiento = $this->estacionamientos->asignarParaVisita(
                            $proyectoId,
                            $estacionamientoId,
                        );
                        $vigenciaHasta = $this->vigencias->vigenciaEstacionamiento($visita, $configuracion);
                    } elseif ($usarEstacionamiento && ! $esVisita) {
                        $estacionamiento = $this->estacionamientos->asignarParaResidente(
                            $proyectoId,
                            (string) $unidadPrincipalId,
                            $estacionamientoId,
                        );
                    }
                }

                $acceso = $this->repositorio->crearAcceso([
                    'proyecto_id' => $proyectoId,
                    'visita_id' => $visita?->id(),
                    'unidad_principal_id' => $unidadPrincipalId,
                    'usuario_residente_id' => $usuarioResidenteId,
                    'tipo_persona' => $tipoPersona->value,
                    'nombre' => $nombre,
                    'documento' => $this->limpiarOpcional($documento),
                    'tipo_movimiento' => TipoMovimiento::Entrada->value,
                    'ocurrido_at' => now(),
                    'registrado_por' => $registradoPorId,
                    'observaciones' => $this->limpiarOpcional($observaciones),
                ]);

                if ($this->limpiarOpcional($patente) !== null) {
                    $this->repositorio->crearVehiculo([
                        'proyecto_id' => $proyectoId,
                        'unidad_principal_id' => $unidadPrincipalId,
                        'visita_id' => $visita?->id(),
                        'registro_acceso_id' => $acceso->id(),
                        'estacionamiento_id' => $estacionamiento?->id(),
                        'patente' => $this->patente($patente),
                        'tipo_vehiculo' => $esVisita
                            ? TipoVehiculo::Visita->value
                            : TipoVehiculo::Residente->value,
                        'entrada_en' => now(),
                        'vigencia_hasta' => $vigenciaHasta?->toDateTimeString(),
                        'registrado_por' => $registradoPorId,
                        'observaciones' => null,
                    ]);
                }

                if ($visita !== null && $visita->estado() === EstadoVisita::Autorizada) {
                    $this->repositorio->actualizarVisita($visita->id(), $proyectoId, [
                        'estado' => EstadoVisita::EnCurso->value,
                    ]);
                }

                return $this->repositorio->obtenerAcceso($acceso->id(), $proyectoId) ?? $acceso;
            });
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'registros_vehiculo_estacionamiento_abierto_unique')) {
                throw EstacionamientoNoDisponibleException::porqueEstaOcupado();
            }

            throw $exception;
        }
    }

    private function nombre(string $nombre, string $alternativo): string
    {
        $nombre = trim($nombre);

        return $nombre !== '' ? $nombre : $alternativo;
    }

    private function limpiarOpcional(?string $valor): ?string
    {
        $valor = $valor !== null ? trim($valor) : null;

        return $valor === '' ? null : $valor;
    }

    private function patente(?string $patente): ?string
    {
        $patente = $this->limpiarOpcional($patente);

        return $patente !== null ? strtoupper($patente) : null;
    }
}
