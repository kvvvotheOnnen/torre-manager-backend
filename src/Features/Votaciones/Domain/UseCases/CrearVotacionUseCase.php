<?php

namespace Features\Votaciones\Domain\UseCases;

use DateTimeImmutable;
use Features\Votaciones\Domain\Entities\Votacion;
use Features\Votaciones\Domain\Repositories\VotacionesRepositoryInterface;
use InvalidArgumentException;

final class CrearVotacionUseCase
{
    private const OPCIONES_POR_DEFECTO = ['Apruebo', 'Rechazo'];

    public function __construct(
        private readonly VotacionesRepositoryInterface $repository,
    ) {}

    /**
     * @param  string[]  $opciones
     *
     * @throws InvalidArgumentException
     */
    public function execute(
        string $proyectoId,
        string $usuarioId,
        string $titulo,
        string $descripcion,
        string $fechaInicio,
        string $fechaFin,
        array $opciones = [],
    ): Votacion {
        $titulo = trim($titulo);
        $descripcion = trim($descripcion);

        if ($titulo === '') {
            throw new InvalidArgumentException('El título de la votación es obligatorio.');
        }

        if ($descripcion === '') {
            throw new InvalidArgumentException('La descripción de la votación es obligatoria.');
        }

        $inicio = $this->fecha($fechaInicio, 'inicio');
        $fin = $this->fecha($fechaFin, 'término');

        if ($fin < $inicio) {
            throw new InvalidArgumentException('La fecha de término no puede ser anterior a la de inicio.');
        }

        $hoy = new DateTimeImmutable(now()->timezone('America/Santiago')->toDateString());

        if ($fin < $hoy) {
            throw new InvalidArgumentException('La fecha de término no puede estar en el pasado.');
        }

        $etiquetas = $this->normalizarOpciones($opciones);

        return $this->repository->crear($proyectoId, $usuarioId, [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'fecha_inicio' => $inicio->format('Y-m-d'),
            'fecha_fin' => $fin->format('Y-m-d'),
            'opciones' => $etiquetas,
        ]);
    }

    private function fecha(string $valor, string $nombre): DateTimeImmutable
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
            throw new InvalidArgumentException("La fecha de {$nombre} no es válida.");
        }

        return $fecha;
    }

    /**
     * @param  string[]  $opciones
     * @return string[]
     */
    private function normalizarOpciones(array $opciones): array
    {
        $etiquetas = [];

        foreach ($opciones as $opcion) {
            $etiqueta = trim((string) $opcion);

            if ($etiqueta === '') {
                throw new InvalidArgumentException('Las opciones de la votación no pueden estar vacías.');
            }

            $etiquetas[] = $etiqueta;
        }

        if ($etiquetas === []) {
            $etiquetas = self::OPCIONES_POR_DEFECTO;
        }

        if (count($etiquetas) !== 2) {
            throw new InvalidArgumentException('La votación debe tener exactamente dos opciones.');
        }

        $normalizadas = array_map(
            static fn (string $etiqueta): string => mb_strtolower($etiqueta),
            $etiquetas,
        );

        if (count(array_unique($normalizadas)) !== 2) {
            throw new InvalidArgumentException('Las opciones de la votación deben ser distintas.');
        }

        return $etiquetas;
    }
}
