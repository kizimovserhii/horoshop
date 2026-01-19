<?php

namespace App\DTO;

readonly class AuthResultDto
{
    public function __construct(
        public bool $success,
        public ?string $token = null,
        public ?UserDto $user = null,
        public ?string $error = null
    ) {}

    public static function success(string $token, UserDto $user): self
    {
        return new self(success: true, token: $token, user: $user);
    }

    public static function failure(string $error): self
    {
        return new self(success: false, error: $error);
    }
}