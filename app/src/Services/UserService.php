<?php

namespace App\Services;

use App\Entity\User;
use App\Repository\UserRepository;
use App\DTO\UserDto;
use App\DTO\ServiceResultDto;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Doctrine\ORM\EntityManagerInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator
    ) {}

    public function getAllUsers(?User $currentUser = null): ServiceResultDto
    {
        if ($this->isRoot($currentUser)) {
            $users = array_map(
                fn(User $user) => UserDto::fromEntity($user),
                $this->userRepository->findAll()
            );
        } else {
            $users = $currentUser ? [UserDto::fromEntity($currentUser)] : [];
        }
        
        return ServiceResultDto::successWithUsers($users);
    }

    public function getUserById(int $id, ?User $currentUser = null): ServiceResultDto
    {
        $user = $this->userRepository->find($id);
        
        if (!$user) {
            return ServiceResultDto::error('User not found');
        }

        if (!$this->isRoot($currentUser) && $user->getId() !== $currentUser?->getId()) {
            return ServiceResultDto::error('Access denied');
        }

        return ServiceResultDto::success(UserDto::fromEntity($user));
    }

    public function createUser(UserDto $userDto, ?User $currentUser = null): ServiceResultDto
    {
        $validationErrors = $this->validateRequiredFields(
            $userDto->toArray(), 
            ['login', 'phone', 'pass']
        );
        if (!empty($validationErrors)) {
            return ServiceResultDto::error($validationErrors);
        }

        $user = new User();
        $user->setLogin($userDto->login)
             ->setPhone($userDto->phone)
             ->setPass($userDto->pass);

        if ($userDto->role && $this->isRoot($currentUser)) {
            $user->setRole($userDto->role);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return ServiceResultDto::error(implode(', ', $errorMessages));
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return ServiceResultDto::success(UserDto::fromEntity($user));
    }

    public function updateUser(int $id, UserDto $userDto, ?User $currentUser = null): ServiceResultDto
    {
        $user = $this->userRepository->find($id);
        if (!$user) {
            return ServiceResultDto::error('User not found');
        }

        if (!$this->isRoot($currentUser) && $user->getId() !== $currentUser?->getId()) {
            return ServiceResultDto::error('Access denied');
        }

        if ($userDto->login) {
            $user->setLogin($userDto->login);
        }
        if ($userDto->phone) {
            $user->setPhone($userDto->phone);
        }
        if ($userDto->pass) {
            $user->setPass($userDto->pass);
        }
        if ($userDto->role && $this->isRoot($currentUser)) {
            $user->setRole($userDto->role);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return ServiceResultDto::error(implode(', ', $errorMessages));
        }

        $this->entityManager->flush();

        return ServiceResultDto::success(UserDto::fromEntity($user));
    }

    public function deleteUser(int $id, ?User $currentUser = null): ServiceResultDto
    {
        if (!$this->isRoot($currentUser)) {
            return ServiceResultDto::error('Access denied. Only root users can delete.');
        }

        $user = $this->userRepository->find($id);
        if (!$user) {
            return ServiceResultDto::error('User not found');
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return ServiceResultDto::successWithMessage('User deleted successfully');
    }

    private function isRoot(?User $user): bool
    {
        return $user && in_array('ROLE_ROOT', $user->getRoles());
    }

    private function validateRequiredFields(array $data, array $requiredFields): ?string
    {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                $missing[] = $field;
            }
        }
        
        return empty($missing) ? null : 'Missing required fields: ' . implode(', ', $missing);
    }
}