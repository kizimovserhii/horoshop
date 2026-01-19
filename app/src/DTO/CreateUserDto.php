<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

readonly class CreateUserDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Login is required')]
        #[Assert\Length(max: 8, maxMessage: 'Login cannot be longer than {{ limit }} characters')]
        public string $login,

        #[Assert\NotBlank(message: 'Phone is required')]
        #[Assert\Length(max: 8, maxMessage: 'Phone cannot be longer than {{ limit }} characters')]
        public string $phone,

        #[Assert\NotBlank(message: 'Password is required')]
        #[Assert\Length(max: 8, maxMessage: 'Password cannot be longer than {{ limit }} characters')]
        public string $pass,

        public ?string $role = null
    ) {}

    public function toUserDto(?int $id = null): UserDto
    {
        return new UserDto(
            id: $id,
            login: $this->login,
            phone: $this->phone,
            pass: $this->pass,
            role: $this->role
        );
    }
}