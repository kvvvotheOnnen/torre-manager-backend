<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Features\Auth\Domain\Exceptions\InvalidCredentialsException;
use Features\Auth\Domain\UseCases\LoginUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginUseCase $loginUseCase,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $sesion = $this->loginUseCase->execute(
                $request->string('email')->toString(),
                $request->string('password')->toString(),
            );
        } catch (InvalidCredentialsException) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $usuario = $sesion->usuario();

        return response()->json([
            'access_token' => $sesion->token(),
            'token_type' => 'Bearer',
            'user' => [
                'id' => $usuario->id(),
                'nombre' => $usuario->nombre(),
                'correo' => $usuario->correo(),
                'rol' => $usuario->rol()->value,
                'rut' => $usuario->rut(),
                'telefono' => $usuario->telefono(),
                'telefono_emergencia' => $usuario->telefonoEmergencia(),
                'nombre_emergencia' => $usuario->nombreEmergencia(),
            ],
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada.',
        ], 200);
    }
}
