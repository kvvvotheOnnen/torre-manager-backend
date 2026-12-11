<?php

namespace Tests\Feature;

use Features\Asistente\Data\Services\LimitadorConsultasCache;
use Features\Asistente\Domain\Exceptions\AsistenteOcupadoException;
use RuntimeException;
use Tests\TestCase;

class LimitadorConsultasCacheTest extends TestCase
{
    public function test_permite_hasta_el_tope_de_consultas_simultaneas(): void
    {
        config()->set('services.ollama.max_concurrentes', 2);
        $limitador = new LimitadorConsultasCache;

        // Dos consultas anidadas simulan dos en curso a la vez; la tercera no tiene cupo.
        $resultado = $limitador->ejecutar(fn () => $limitador->ejecutar(function () use ($limitador): string {
            try {
                $limitador->ejecutar(fn (): string => 'no debería ejecutarse');
                $this->fail('Se esperaba AsistenteOcupadoException.');
            } catch (AsistenteOcupadoException) {
                return 'dos en curso';
            }
        }));

        $this->assertSame('dos en curso', $resultado);
        // Al terminar, los cupos quedan libres otra vez.
        $this->assertSame('ok', $limitador->ejecutar(fn (): string => 'ok'));
    }

    public function test_libera_el_cupo_si_la_consulta_falla(): void
    {
        config()->set('services.ollama.max_concurrentes', 1);
        $limitador = new LimitadorConsultasCache;

        try {
            $limitador->ejecutar(fn () => throw new RuntimeException('falla'));
        } catch (RuntimeException) {
        }

        $this->assertSame('ok', $limitador->ejecutar(fn (): string => 'ok'));
    }
}
