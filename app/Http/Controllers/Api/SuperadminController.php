<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\ActualizarProyectoRequest;
use App\Http\Requests\Superadmin\CrearAdministradorRequest;
use App\Http\Requests\Superadmin\CrearProyectoRequest;
use App\Http\Requests\Superadmin\GuardarPasoProyectoBorradorRequest;
use App\Http\Requests\Superadmin\IniciarProyectoBorradorRequest;
use Features\Acceso\Domain\Entities\VinculoUnidad;
use Features\Acceso\Domain\Services\AccesoProyectoService;
use Features\Acceso\Domain\UseCases\ListarVinculosUsuarioUseCase;
use Features\Dashboard\Domain\Entities\ModuloSistema;
use Features\Superadmin\Domain\Entities\Administrador;
use Features\Superadmin\Domain\Entities\InstalacionExtra;
use Features\Superadmin\Domain\Entities\ProyectoDetalle;
use Features\Superadmin\Domain\Entities\ResumenProyecto;
use Features\Superadmin\Domain\Exceptions\EmailDuplicadoException;
use Features\Superadmin\Domain\Exceptions\RecursoNoEncontradoException;
use Features\Superadmin\Domain\UseCases\ActualizarProyectoUseCase;
use Features\Superadmin\Domain\UseCases\BuscarProyectoUseCase;
use Features\Superadmin\Domain\UseCases\CrearAdministradorUseCase;
use Features\Superadmin\Domain\UseCases\CrearProyectoYAsignarAdministradoresUseCase;
use Features\Superadmin\Domain\UseCases\DescartarProyectoBorradorUseCase;
use Features\Superadmin\Domain\UseCases\EliminarProyectoUseCase;
use Features\Superadmin\Domain\UseCases\GuardarPasoProyectoUseCase;
use Features\Superadmin\Domain\UseCases\IniciarProyectoBorradorUseCase;
use Features\Superadmin\Domain\UseCases\ListarAdministradoresUseCase;
use Features\Superadmin\Domain\UseCases\ListarProyectosConConteosUseCase;
use Features\Superadmin\Domain\UseCases\ListarProyectosDelUsuarioUseCase;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

final class SuperadminController extends Controller
{
    public function __construct(
        private readonly ListarProyectosConConteosUseCase $listarProyectosUseCase,
        private readonly ListarAdministradoresUseCase $listarAdministradoresUseCase,
        private readonly CrearAdministradorUseCase $crearAdministradorUseCase,
        private readonly CrearProyectoYAsignarAdministradoresUseCase $crearProyectoUseCase,
        private readonly ListarProyectosDelUsuarioUseCase $listarProyectosDelUsuarioUseCase,
        private readonly BuscarProyectoUseCase $buscarProyectoUseCase,
        private readonly ActualizarProyectoUseCase $actualizarProyectoUseCase,
        private readonly EliminarProyectoUseCase $eliminarProyectoUseCase,
        private readonly IniciarProyectoBorradorUseCase $iniciarProyectoBorradorUseCase,
        private readonly GuardarPasoProyectoUseCase $guardarPasoProyectoUseCase,
        private readonly DescartarProyectoBorradorUseCase $descartarProyectoBorradorUseCase,
        private readonly AccesoProyectoService $accesoProyecto,
        private readonly ListarVinculosUsuarioUseCase $listarVinculosUsuarioUseCase,
    ) {}

    public function proyectos(): JsonResponse
    {
        $proyectos = array_map(
            fn (ResumenProyecto $proyecto) => [
                'id' => $proyecto->id(),
                'nombre' => $proyecto->nombre(),
                'descripcion' => $proyecto->descripcion(),
                'agrupaciones' => $proyecto->agrupaciones(),
                'unidades_principales' => $proyecto->unidadesPrincipales(),
                'unidades_accesorias' => $proyecto->unidadesAccesorias(),
            ],
            $this->listarProyectosUseCase->execute(),
        );

        return response()->json(['proyectos' => $proyectos]);
    }

    public function crearProyecto(CrearProyectoRequest $request): JsonResponse
    {
        try {
            $proyecto = $this->crearProyectoUseCase->execute(
                $request->string('nombre')->toString(),
                $request->input('descripcion'),
                $request->string('tipo_condominio')->toString(),
                $request->input('modulos', []),
                $request->input('agrupaciones', []),
                $request->input('instalaciones', []),
                array_map('strval', $request->input('admin_ids', [])),
                (int) $request->input('estacionamientos', 0),
                (int) $request->input('bodegas', 0),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializarProyectoDetalle($proyecto), 201);
    }

    public function iniciarProyectoBorrador(IniciarProyectoBorradorRequest $request): JsonResponse
    {
        try {
            $proyecto = $this->iniciarProyectoBorradorUseCase->execute(
                $request->string('nombre')->toString(),
                $request->input('descripcion'),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($this->serializarProyectoDetalle($proyecto), 201);
    }

    public function guardarPasoProyecto(GuardarPasoProyectoBorradorRequest $request, string $proyecto): JsonResponse
    {
        try {
            $detalle = $this->guardarPasoProyectoUseCase->execute(
                $proyecto,
                $request->has('nombre') ? $request->string('nombre')->toString() : null,
                $request->has('descripcion') ? (string) ($request->input('descripcion') ?? '') : null,
                $request->has('tipo_condominio') ? $request->string('tipo_condominio')->toString() : null,
                $request->has('agrupaciones') ? $request->input('agrupaciones', []) : null,
                $request->has('clasificaciones') ? $request->input('clasificaciones', []) : null,
                $request->has('instalaciones') ? $request->input('instalaciones', []) : null,
                $request->has('modulos') ? array_map('strval', $request->input('modulos', [])) : null,
                $request->has('modulos_deshabilitados') ? array_map('strval', $request->input('modulos_deshabilitados', [])) : null,
                $request->has('admin_ids') ? array_map('strval', $request->input('admin_ids', [])) : null,
                $request->has('administradores_nuevos') ? $request->input('administradores_nuevos', []) : null,
                $request->boolean('reset_estructura'),
                $request->boolean('finalizar'),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializarProyectoDetalle($detalle));
    }

    public function descartarProyectoBorrador(string $proyecto): JsonResponse
    {
        try {
            $this->descartarProyectoBorradorUseCase->execute($proyecto);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json(null, 204);
    }

    public function verProyecto(string $proyecto): JsonResponse
    {
        try {
            $detalle = $this->buscarProyectoUseCase->execute($proyecto);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializarProyectoDetalle($detalle));
    }

    public function actualizarProyecto(ActualizarProyectoRequest $request, string $proyecto): JsonResponse
    {
        try {
            $detalle = $this->actualizarProyectoUseCase->execute(
                $proyecto,
                $request->string('nombre')->toString(),
                $request->input('descripcion'),
                $request->input('modulos', []),
                array_map('strval', $request->input('modulos_deshabilitados', [])),
                $request->input('instalaciones', []),
                array_map('strval', $request->input('admin_ids', [])),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json($this->serializarProyectoDetalle($detalle));
    }

    public function eliminarProyecto(string $proyecto): JsonResponse
    {
        try {
            $this->eliminarProyectoUseCase->execute($proyecto);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json(null, 204);
    }

    public function misProyectos(): JsonResponse
    {
        try {
            $proyectos = $this->listarProyectosDelUsuarioUseCase->execute((string) auth()->id());
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        $usuarioId = (string) auth()->id();

        return response()->json([
            'proyectos' => array_map(
                fn (ProyectoDetalle $proyecto) => [
                    ...$this->serializarProyectoDetalle($proyecto),
                    'rol' => $this->accesoProyecto->rolEn($usuarioId, $proyecto->id())?->value,
                    'unidades' => $this->unidadesActualesEn($usuarioId, $proyecto->id()),
                ],
                $proyectos,
            ),
        ]);
    }

    /**
     * Unidades con vínculo vigente del usuario en el proyecto, para que el
     * selector de proyecto muestre a qué unidades corresponde cada uno.
     *
     * @return array<int, array<string, mixed>>
     */
    private function unidadesActualesEn(string $usuarioId, string $proyectoId): array
    {
        $vinculos = array_filter(
            $this->listarVinculosUsuarioUseCase->execute($usuarioId, $proyectoId),
            static fn (VinculoUnidad $vinculo) => $vinculo->esActual(),
        );

        return array_values(array_map(
            static fn (VinculoUnidad $vinculo) => [
                'unidad_principal_id' => $vinculo->unidadPrincipalId(),
                'unidad' => $vinculo->unidadIdentificador(),
                'agrupacion' => $vinculo->agrupacionNombre(),
                'tipo_vinculo' => $vinculo->tipo()->value,
            ],
            $vinculos,
        ));
    }

    public function administradores(): JsonResponse
    {
        $administradores = array_map(
            fn (Administrador $administrador) => [
                'id' => $administrador->id(),
                'nombre' => $administrador->nombre(),
                'email' => $administrador->correo(),
                'rol' => $administrador->rol()->value,
                'proyectos' => array_map(
                    static fn ($proyecto) => [
                        'id' => $proyecto->id(),
                        'nombre' => $proyecto->nombre(),
                    ],
                    $administrador->proyectos(),
                ),
            ],
            $this->listarAdministradoresUseCase->execute(),
        );

        return response()->json(['administradores' => $administradores]);
    }

    public function crearAdministrador(CrearAdministradorRequest $request): JsonResponse
    {
        try {
            $administrador = $this->crearAdministradorUseCase->execute(
                $request->string('nombre')->toString(),
                $request->string('email')->toString(),
                $request->string('password')->toString(),
                $request->has('proyecto_ids')
                    ? array_map('strval', $request->input('proyecto_ids', []))
                    : null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (EmailDuplicadoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (RecursoNoEncontradoException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        return response()->json([
            'id' => $administrador->id(),
            'nombre' => $administrador->nombre(),
            'email' => $administrador->correo(),
            'rol' => $administrador->rol()->value,
            'proyectos' => array_map(
                static fn ($proyecto) => [
                    'id' => $proyecto->id(),
                    'nombre' => $proyecto->nombre(),
                ],
                $administrador->proyectos(),
            ),
        ], 201);
    }

    private function serializarProyectoDetalle(ProyectoDetalle $proyecto): array
    {
        return [
            'id' => $proyecto->id(),
            'nombre' => $proyecto->nombre(),
            'descripcion' => $proyecto->descripcion(),
            'tipo_condominio' => $proyecto->tipoCondominio()->value,
            'modulos' => array_map(
                static fn (ModuloSistema $modulo) => $modulo->value,
                $proyecto->modulos(),
            ),
            'modulos_deshabilitados' => $proyecto->modulosDeshabilitados(),
            'instalaciones_extra' => array_map(
                static fn (InstalacionExtra $instalacion) => [
                    'id' => $instalacion->id(),
                    'nombre' => $instalacion->nombre(),
                    'capacidad' => $instalacion->capacidad(),
                    'descripcion' => $instalacion->descripcion(),
                    'atributos' => $instalacion->atributos() === [] ? (object) [] : $instalacion->atributos(),
                ],
                $proyecto->instalacionesExtra(),
            ),
            'admin_ids' => $proyecto->administradoresIds(),
            'estado' => $proyecto->estado()->value,
        ];
    }
}
