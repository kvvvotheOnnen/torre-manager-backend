<?php

namespace Features\Asistente\Data\Services;

use Features\Asistente\Domain\Contracts\LimitadorConsultasIA;
use Features\Asistente\Domain\Exceptions\AsistenteOcupadoException;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

/**
 * Semáforo con N cupos hechos con locks del cache de Laravel. Cada consulta
 * toma el primer cupo libre y lo suelta al terminar; si el proceso muere,
 * el lock expira solo tras el timeout del modelo más un margen.
 */
final class LimitadorConsultasCache implements LimitadorConsultasIA
{
    private const MARGEN_SEGUNDOS = 30;

    public function ejecutar(callable $consulta): mixed
    {
        $cupo = $this->tomarCupo() ?? throw AsistenteOcupadoException::sinCupo();

        try {
            return $consulta();
        } finally {
            $cupo->release();
        }
    }

    private function tomarCupo(): ?Lock
    {
        $cupos = max(1, (int) config('services.ollama.max_concurrentes', 15));
        $duracion = (int) config('services.ollama.timeout', 180) + self::MARGEN_SEGUNDOS;

        for ($i = 1; $i <= $cupos; $i++) {
            $lock = Cache::lock('asistente:cupo:'.$i, $duracion);

            if ($lock->get()) {
                return $lock;
            }
        }

        return null;
    }
}
