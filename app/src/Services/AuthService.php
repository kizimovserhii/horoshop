<?php

namespace App\Services;

use App\DTO\LoginDto;
use App\DTO\AuthResultDto;
use App\DTO\UserDto;
use App\Repository\UserRepository;

class AuthService
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {}

    public function authenticate(LoginDto $loginDto): AuthResultDto
    {
        $user = $this->userRepository->findOneBy([
            'login' => $loginDto->login,
            'pass' => $loginDto->password
        ]);

        if (!$user) {
            return AuthResultDto::failure('Invalid credentials');
        }

        $token = $this->generateToken($user->getLogin(), $user->getRole());
        $userDto = UserDto::fromEntity($user);

        return AuthResultDto::success($token, $userDto);
    }

    private function generateToken(string $login, string $role): string
    {
        if ($role === 'root') {
            return 'root_token_123';
        }
        
        return 'user_token_456';
    }
}