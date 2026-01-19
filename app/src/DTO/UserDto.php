<?php

namespace App\DTO;

readonly class UserDto implements \JsonSerializable
{
    public function __construct(
        public ?int $id = null,
        public ?string $login = null,
        public ?string $phone = null,
        public ?string $pass = null,
        public ?string $role = null
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'login' => $this->login,
            'phone' => $this->phone,
            'pass' => $this->pass,
            'role' => $this->role
        ], fn($value) => $value !== null);
    }

    public function toPublicArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'login' => $this->login,
            'phone' => $this->phone
        ], fn($value) => $value !== null);
    }

    public function toFullArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'login' => $this->login,
            'pass' => $this->pass,
            'phone' => $this->phone
        ], fn($value) => $value !== null);
    }

    public function toGetResponse(): array
    {
        return array_filter([
            'login' => $this->login,
            'pass' => $this->pass,
            'phone' => $this->phone
        ], fn($value) => $value !== null);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            login: $data['login'] ?? null,
            phone: $data['phone'] ?? null,
            pass: $data['pass'] ?? null,
            role: $data['role'] ?? null
        );
    }

    public static function fromEntity(\App\Entity\User $user): self
    {
        return new self(
            id: $user->getId(),
            login: $user->getLogin(),
            phone: $user->getPhone(),
            pass: $user->getPass(),
            role: $user->getRole()
        );
    }

    public function jsonSerialize(): array
    {
        return $this->toPublicArray();
    }
}