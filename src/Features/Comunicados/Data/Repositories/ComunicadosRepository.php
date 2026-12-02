<?php

namespace Features\Comunicados\Data\Repositories;

use App\Models\Comunicado as ComunicadoModel;
use App\Models\ComunicadoLectura as ComunicadoLecturaModel;
use Features\Acceso\Domain\Entities\UnidadContexto;
use Features\Acceso\Domain\Repositories\VinculoUnidadRepositoryInterface;
use Features\Archivos\Domain\Contracts\AlmacenArchivos;
use Features\Comunicados\Domain\Entities\CategoriaComunicado;
use Features\Comunicados\Domain\Entities\Comunicado;
use Features\Comunicados\Domain\Entities\DestinatariosComunicado;
use Features\Comunicados\Domain\Entities\EstadoComunicado;
use Features\Comunicados\Domain\Entities\MetricasLectura;
use Features\Comunicados\Domain\Entities\TipoComunicado;
use Features\Comunicados\Domain\Exceptions\ComunicadoNoEncontradoException;
use Features\Comunicados\Domain\Repositories\ComunicadosRepositoryInterface;

final class ComunicadosRepository implements ComunicadosRepositoryInterface
{
    public function __construct(
        private readonly VinculoUnidadRepositoryInterface $vinculos,
        private readonly AlmacenArchivos $almacen,
    ) {}

    public function listar(
        string $proyectoId,
        string $usuarioId,
        bool $esGestor,
        ?TipoComunicado $tipo = null,
        ?EstadoComunicado $estado = null,
        ?CategoriaComunicado $categoria = null,
        bool $incluirMetricas = false,
    ): array {
        $contextos = $this->contextos($proyectoId);

        $modelos = ComunicadoModel::query()
            ->with('autor')
            ->where('proyecto_id', $proyectoId)
            ->when($tipo !== null, fn ($query) => $query->where('tipo', $tipo->value))
            ->when($estado !== null, fn ($query) => $query->where('estado', $estado->value))
            ->when($categoria !== null, fn ($query) => $query->where('categoria', $categoria->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (ComunicadoModel $modelo): bool => $esGestor || $this->esVisible($modelo, $usuarioId, $contextos));

        return $modelos
            ->values()
            ->map(fn (ComunicadoModel $modelo): Comunicado => $this->aEntidad($modelo, $contextos, $incluirMetricas))
            ->all();
    }

    public function obtener(
        string $id,
        string $proyectoId,
        string $usuarioId,
        bool $esGestor,
        bool $incluirMetricas = false,
    ): Comunicado {
        $contextos = $this->contextos($proyectoId);

        $modelo = ComunicadoModel::query()
            ->with('autor')
            ->where('proyecto_id', $proyectoId)
            ->find($id);

        if ($modelo === null || (! $esGestor && ! $this->esVisible($modelo, $usuarioId, $contextos))) {
            throw ComunicadoNoEncontradoException::porqueNoExiste();
        }

        return $this->aEntidad($modelo, $contextos, $incluirMetricas);
    }

    public function crear(array $datos): Comunicado
    {
        $modelo = ComunicadoModel::query()->create($datos);
        $modelo->load('autor');

        return $this->aEntidad($modelo, $this->contextos((string) $modelo->proyecto_id), true);
    }

    public function actualizar(
        string $id,
        string $proyectoId,
        array $datos,
        bool $incluirMetricas = false,
    ): Comunicado {
        $modelo = ComunicadoModel::query()
            ->where('proyecto_id', $proyectoId)
            ->find($id);

        if ($modelo === null) {
            throw ComunicadoNoEncontradoException::porqueNoExiste();
        }

        $modelo->fill($datos);
        $modelo->save();
        $modelo->load('autor');

        return $this->aEntidad($modelo, $this->contextos($proyectoId), $incluirMetricas);
    }

    public function eliminar(string $id, string $proyectoId): void
    {
        $modelo = ComunicadoModel::query()
            ->where('proyecto_id', $proyectoId)
            ->find($id);

        if ($modelo === null) {
            throw ComunicadoNoEncontradoException::porqueNoExiste();
        }

        $this->almacen->eliminar($modelo->archivo_ruta);
        $modelo->delete();
    }

    public function registrarLecturas(array $comunicadoIds, string $usuarioId, string $proyectoId): void
    {
        if ($comunicadoIds === []) {
            return;
        }

        $contexto = $this->contextoDeUsuario($usuarioId, $this->contextos($proyectoId));

        if ($contexto === null) {
            return;
        }

        $ahora = now();

        foreach (array_unique($comunicadoIds) as $comunicadoId) {
            $requiereConfirmacion = ComunicadoModel::query()
                ->where('proyecto_id', $proyectoId)
                ->whereKey($comunicadoId)
                ->where('requiere_confirmacion', true)
                ->exists();

            if (! $requiereConfirmacion) {
                continue;
            }

            ComunicadoLecturaModel::query()->insertOrIgnore([
                'comunicado_id' => $comunicadoId,
                'usuario_id' => $usuarioId,
                'unidad_principal_id' => $contexto->unidadPrincipalId(),
                'leido_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    public function usuariosDestinatarios(
        string $proyectoId,
        DestinatariosComunicado $destinatarios,
        ?string $excluirUsuarioId = null,
    ): array {
        $usuarios = [];

        foreach ($this->contextos($proyectoId) as $contexto) {
            if ($destinatarios === DestinatariosComunicado::TodaLaComunidad
                || $destinatarios === DestinatariosComunicado::Propietarios) {
                $this->agregarUsuario($usuarios, $contexto->propietarioId());
            }

            if ($destinatarios === DestinatariosComunicado::TodaLaComunidad
                || $destinatarios === DestinatariosComunicado::Residentes) {
                $this->agregarUsuario($usuarios, $contexto->ocupanteId());
            }
        }

        if ($excluirUsuarioId !== null) {
            $usuarios = array_values(array_filter(
                $usuarios,
                fn (string $usuarioId): bool => $usuarioId !== $excluirUsuarioId,
            ));
        }

        return array_values(array_unique($usuarios));
    }

    /**
     * @return UnidadContexto[]
     */
    private function contextos(string $proyectoId): array
    {
        return $this->vinculos->contextosDeUnidades([(int) $proyectoId]);
    }

    /**
     * @param  UnidadContexto[]  $contextos
     */
    private function esVisible(ComunicadoModel $modelo, string $usuarioId, array $contextos): bool
    {
        return match ($modelo->destinatarios) {
            DestinatariosComunicado::TodaLaComunidad => true,
            DestinatariosComunicado::Propietarios => $this->tieneContexto(
                $contextos,
                $usuarioId,
                propietario: true,
            ),
            DestinatariosComunicado::Residentes => $this->tieneContexto(
                $contextos,
                $usuarioId,
                propietario: false,
            ),
        };
    }

    /**
     * @param  UnidadContexto[]  $contextos
     */
    private function tieneContexto(array $contextos, string $usuarioId, bool $propietario): bool
    {
        foreach ($contextos as $contexto) {
            $id = $propietario ? $contexto->propietarioId() : $contexto->ocupanteId();

            if ($id !== null && $id === $usuarioId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  UnidadContexto[]  $contextos
     */
    private function contextoDeUsuario(string $usuarioId, array $contextos): ?UnidadContexto
    {
        foreach ($contextos as $contexto) {
            if ($contexto->propietarioId() === $usuarioId || $contexto->ocupanteId() === $usuarioId) {
                return $contexto;
            }
        }

        return null;
    }

    /**
     * @param  UnidadContexto[]  $contextos
     */
    private function aEntidad(ComunicadoModel $modelo, array $contextos, bool $incluirMetricas): Comunicado
    {
        $metricas = $incluirMetricas && $modelo->requiere_confirmacion
            ? $this->metricas($modelo, $contextos)
            : null;

        return new Comunicado(
            id: (string) $modelo->getKey(),
            proyectoId: (string) $modelo->proyecto_id,
            tipo: $modelo->tipo,
            titulo: $modelo->titulo,
            mensaje: $modelo->mensaje,
            categoria: $modelo->categoria,
            destinatarios: $modelo->destinatarios,
            estado: $modelo->estado,
            archivoUrl: $this->almacen->url($modelo->archivo_ruta),
            archivoNombre: $modelo->archivo_nombre,
            archivoMime: $modelo->archivo_mime,
            requiereConfirmacion: $modelo->requiere_confirmacion,
            autorId: (string) $modelo->autor_id,
            autorNombre: $modelo->autor?->nombre ?? 'Administración',
            creadoEn: $modelo->created_at?->toIso8601String(),
            resueltoEn: $modelo->resuelto_en?->toIso8601String(),
            metricas: $metricas,
        );
    }

    /**
     * @param  UnidadContexto[]  $contextos
     */
    private function metricas(ComunicadoModel $modelo, array $contextos): MetricasLectura
    {
        $unidades = $this->unidadesDestino($contextos, $modelo->destinatarios);

        $leidas = $unidades === []
            ? 0
            : (int) ComunicadoLecturaModel::query()
                ->where('comunicado_id', $modelo->getKey())
                ->whereIn('unidad_principal_id', $unidades)
                ->distinct()
                ->count('unidad_principal_id');

        return new MetricasLectura(
            totalUnidades: count($unidades),
            unidadesLeidas: $leidas,
        );
    }

    /**
     * @param  UnidadContexto[]  $contextos
     * @return string[]
     */
    private function unidadesDestino(array $contextos, DestinatariosComunicado $destinatarios): array
    {
        $unidades = [];

        foreach ($contextos as $contexto) {
            $aplica = match ($destinatarios) {
                DestinatariosComunicado::TodaLaComunidad => $contexto->propietarioId() !== null
                    || $contexto->ocupanteId() !== null,
                DestinatariosComunicado::Propietarios => $contexto->propietarioId() !== null,
                DestinatariosComunicado::Residentes => $contexto->ocupanteId() !== null,
            };

            if ($aplica) {
                $unidades[] = $contexto->unidadPrincipalId();
            }
        }

        return array_values(array_unique($unidades));
    }

    /**
     * @param  string[]  $usuarios
     */
    private function agregarUsuario(array &$usuarios, ?string $usuarioId): void
    {
        if ($usuarioId !== null && $usuarioId !== '') {
            $usuarios[] = $usuarioId;
        }
    }
}
