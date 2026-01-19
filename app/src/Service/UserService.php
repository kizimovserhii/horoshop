<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use App\DTO\UserDTO;
use App\DTO\ServiceResultDTO;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Doctrine\ORM\EntityManagerInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator
    ) {}

    public function getAllUsers(?User $currentUser = null): ServiceResultDTO
    {
        if ($this->isRoot($currentUser)) {
            $users = array_map(
                fn(User $user) => UserDTO::fromEntity($user),
                $this->userRepository->findAll()
            );
        } else {
            $users = $currentUser ? [UserDTO::fromEntity($currentUser)] : [];
        }
        
        return ServiceResultDTO::successWithUsers($users);
    }

    public function getUserById(int $id, ?User $currentUser = null): ServiceResultDTO
    {
        $user = $this->userRepository->find($id);
        
        if (!$user) {
            return ServiceResultDTO::error('User not found');
        }

        if (!$this->isRoot($currentUser) && $user->getId() !== $currentUser?->getId()) {
            return ServiceResultDTO::error('Access denied');
        }

        return ServiceResultDTO::success(UserDTO::fromEntity($user));
    }

    public function createUser(UserDTO $userDTO, ?User $currentUser = null): ServiceResultDTO
    {
        $validationErrors = $this->validateRequiredFields(
            $userDTO->toArray(), 
            ['login', 'phone', 'pass']
        );
        if (!empty($validationErrors)) {
            return ServiceResultDTO::error($validationErrors);
        }

        $user = new User();
        $user->setLogin($userDTO->login)
             ->setPhone($userDTO->phone)
             ->setPass($userDTO->pass);

        if ($userDTO->role && $this->isRoot($currentUser)) {
            $user->setRole($userDTO->role);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return ServiceResultDTO::error(implode(', ', $errorMessages));
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return ServiceResultDTO::success(UserDTO::fromEntity($user));
    }

    public function updateUser(int $id, UserDTO $userDTO, ?User $currentUser = null): ServiceResultDTO
    {
        $user = $this->userRepository->find($id);
        if (!$user) {
            return ServiceResultDTO::error('User not found');
        }

        if (!$this->isRoot($currentUser) && $user->getId() !== $currentUser?->getId()) {
            return ServiceResultDTO::error('Access denied');
        }

        if ($userDTO->login) {
            $user->setLogin($userDTO->login);
        }
        if ($userDTO->phone) {
            $user->setPhone($userDTO->phone);
        }
        if ($userDTO->pass) {
            $user->setPass($userDTO->pass);
        }
        if ($userDTO->role && $this->isRoot($currentUser)) {
            $user->setRole($userDTO->role);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }
            return ServiceResultDTO::error(implode(', ', $errorMessages));
        }

        $this->entityManager->flush();

        return ServiceResultDTO::success(UserDTO::fromEntity($user));
    }

    public function deleteUser(int $id, ?User $currentUser = null): ServiceResultDTO
    {
        if (!$this->isRoot($currentUser)) {
            return ServiceResultDTO::error('Access denied. Only root users can delete.');
        }

        $user = $this->userRepository->find($id);
        if (!$user) {
            return ServiceResultDTO::error('User not found');
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return ServiceResultDTO::successWithMessage('User deleted successfully');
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