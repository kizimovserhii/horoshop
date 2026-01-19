<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

readonly class LoginDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Login is required')]
        public string $login,

        #[Assert\NotBlank(message: 'Password is required')]
        public string $password
    ) {}
}