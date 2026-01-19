<?php

namespace App\Controller\Api\V1;

use App\Services\AuthService;
use App\DTO\LoginDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/v1/api', name: 'api_v1_auth')]
class LoginController extends AbstractController
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    #[Route('/login', name: '_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $loginDto = new LoginDto(
            login: $data['login'] ?? '',
            password: $data['password'] ?? ''
        );

        $result = $this->authService->authenticate($loginDto);

        if (!$result->success) {
            return new JsonResponse(['error' => $result->error], Response::HTTP_UNAUTHORIZED);
        }

        return new JsonResponse([
            'token' => $result->token,
            'user' => $result->user->toPublicArray()
        ]);
    }
}