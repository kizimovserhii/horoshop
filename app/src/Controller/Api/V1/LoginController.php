<?php

namespace App\Controller\Api\V1;

use App\Services\AuthService;
use App\DTO\LoginDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/v1/api', name: 'api_v1_auth')]
class LoginController extends AbstractController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator
    ) {}

    #[Route('/login', name: '_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            $loginDto = $this->serializer->deserialize(
                $request->getContent(),
                LoginDto::class,
                'json'
            );
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $errors = $this->validator->validate($loginDto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return new JsonResponse(['error' => implode(', ', $errorMessages)], Response::HTTP_BAD_REQUEST);
        }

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