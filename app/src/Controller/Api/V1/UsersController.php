<?php

namespace App\Controller\Api\V1;

use App\Services\UserService;
use App\DTO\UserDto;
use App\DTO\CreateUserDto;
use App\DTO\UpdateUserDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/v1/api/users', name: 'api_v1_users')]
class UsersController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator
    ) {}

    #[Route('', name: '_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): JsonResponse
    {
        $currentUser = $this->getUser();
        $result = $this->userService->getAllUsers($currentUser);

        if (!$result->success) {
            return new JsonResponse(['error' => $result->error], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($result->getUsersAsPublicArray());
    }

    #[Route('/{id}', name: '_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function show(int $id): JsonResponse
    {
        $currentUser = $this->getUser();
        $result = $this->userService->getUserById($id, $currentUser);

        if (!$result->success) {
            if ($result->error === 'User not found') {
                throw new NotFoundHttpException($result->error);
            }
            return new JsonResponse(['error' => $result->error], Response::HTTP_FORBIDDEN);
        }

        return new JsonResponse($result->data->toGetResponse());
    }

    #[Route('', name: '_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request): JsonResponse
    {
        try {
            $createUserDto = $this->serializer->deserialize(
                $request->getContent(),
                CreateUserDto::class,
                'json'
            );
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $errors = $this->validator->validate($createUserDto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return new JsonResponse(['error' => implode(', ', $errorMessages)], Response::HTTP_BAD_REQUEST);
        }

        $userDto = $createUserDto->toUserDto();
        $currentUser = $this->getUser();
        $result = $this->userService->createUser($userDto, $currentUser);

        if (!$result->success) {
            return new JsonResponse(['error' => $result->error], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($result->data->toFullArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: '_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $requestData = json_decode($request->getContent(), true);
            if (!$requestData) {
                return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
            }
            
            $requestData['userId'] = $id;
            
            $updateUserDto = $this->serializer->denormalize(
                $requestData,
                UpdateUserDto::class
            );
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $errors = $this->validator->validate($updateUserDto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return new JsonResponse(['error' => implode(', ', $errorMessages)], Response::HTTP_BAD_REQUEST);
        }

        $userDto = $updateUserDto->toUserDto();
        $currentUser = $this->getUser();
        $result = $this->userService->updateUser($id, $userDto, $currentUser);

        if (!$result->success) {
            if ($result->error === 'User not found') {
                throw new NotFoundHttpException($result->error);
            }
            if ($result->error === 'Access denied') {
                return new JsonResponse(['error' => $result->error], Response::HTTP_FORBIDDEN);
            }
            return new JsonResponse(['error' => $result->error], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['id' => $result->data->id]);
    }

    #[Route('/{id}', name: '_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ROOT')]
    public function delete(int $id): JsonResponse
    {
        $currentUser = $this->getUser();
        $result = $this->userService->deleteUser($id, $currentUser);

        if (!$result->success) {
            if ($result->error === 'User not found') {
                throw new NotFoundHttpException($result->error);
            }
            return new JsonResponse(['error' => $result->error], Response::HTTP_FORBIDDEN);
        }

        return new JsonResponse(['message' => $result->message]);
    }
}