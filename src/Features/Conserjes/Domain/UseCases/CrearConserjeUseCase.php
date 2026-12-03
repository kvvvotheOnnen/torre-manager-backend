<?php

namespace Features\Conserjes\Domain\UseCases;

use Features\Auth\Domain\Exceptions\RutInvalidoException;
use Features\Auth\Domain\ValueObjects\Rut;
use Features\Conserjes\Domain\Entities\Conserje;
use Features\Conserjes\Domain\Exceptions\ConserjeDuplicadoException;
use Features\Conserjes\Domain\Exceptions\ConserjeInvalidoException;
use Features\Conserjes\Domain\Repositories\ConserjeRepositoryInterface;
use InvalidArgumentException;

final class CrearConserjeUseCase
{
    private const PASSWORD_MIN_LENGTH = 8;

    public function __construct(
        private readonly ConserjeRepositoryInterface $repository,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws RutInvalidoException
     * @throws ConserjeDuplicadoException
     * @throws ConserjeInvalidoException
     */
    public function execute(
        string $proyectoId,
        string $nombre,
        string $email,
        string $password,
        string $rut,
    ): Conserje {
        $nombre = trim($nombre);
        $email = trim($email);

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del conserje es obligatorio.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('El correo electrónico no es válido.');
        }

        if (mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            throw new InvalidArgumentException(
                'La contraseña debe tener al menos '.self::PASSWORD_MIN_LENGTH.' caracteres.',
            );
        }

        $rutNormalizado = Rut::desde($rut)->valor();

        if ($this->repository->buscarPorEmail($email) !== null) {
            throw ConserjeDuplicadoException::porqueEmailYaExiste();
        }

        if ($this->repository->existeRut($rutNormalizado)) {
            throw ConserjeInvalidoException::porqueRutDuplicado();
        }

        return $this->repository->crearConMembresia(
            $proyectoId,
            $nombre,
            $email,
            $password,
            $rutNormalizado,
        );
    }
}
