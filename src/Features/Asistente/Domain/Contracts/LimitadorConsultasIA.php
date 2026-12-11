<?php

namespace Features\Asistente\Domain\Contracts;

use Features\Asistente\Domain\Exceptions\AsistenteOcupadoException;

/**
 * Limita cuántas consultas al modelo de IA pueden estar en curso a la vez,
 * para no agotar los recursos del servidor.
 */
interface LimitadorConsultasIA
{
    /**
     * Ejecuta la consulta si hay cupo y libera el cupo al terminar, incluso si falla.
     *
     * @template T
     *
     * @param  callable(): T  $consulta
     * @return T
     *
     * @throws AsistenteOcupadoException si no hay cupo disponible
     */
    public function ejecutar(callable $consulta): mixed;
}
