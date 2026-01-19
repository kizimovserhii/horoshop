<?php

namespace App\DTO;

readonly class ServiceResultDto
{
    public function __construct(
        public bool $success,
        public ?UserDto $data = null,
        public ?array $users = null,
        public ?string $error = null,
        public ?string $message = null
    ) {}

    public static function success(UserDto $data): self
    {
        return new self(success: true, data: $data);
    }

    public static function successWithUsers(array $users): self
    {
        return new self(success: true, users: $users);
    }

    public static function successWithMessage(string $message): self
    {
        return new self(success: true, message: $message);
    }

    public static function error(string $error): self
    {
        return new self(success: false, error: $error);
    }

    public function getUsersAsPublicArray(): array
    {
        return $this->users ?? [];
    }
}