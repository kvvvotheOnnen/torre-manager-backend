<?php

namespace Features\GastosComunes\Domain\Entities;

final class TransaccionWebpayIniciada
{
    public function __construct(
        private readonly string $token,
        private readonly string $url,
    ) {}

    public function token(): string
    {
        return $this->token;
    }

    public function url(): string
    {
        return $this->url;
    }
}
