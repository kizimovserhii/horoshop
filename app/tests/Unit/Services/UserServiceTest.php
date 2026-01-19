<?php

namespace App\Tests\Unit\Services;

use App\Services\UserService;
use App\Entity\User;
use App\Repository\UserRepository;
use App\DTO\UserDto;
use App\DTO\ServiceResultDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class UserServiceTest extends TestCase
{
    private UserService $userService;
    private UserRepository|MockObject $userRepository;
    private EntityManagerInterface|MockObject $entityManager;
    private ValidatorInterface|MockObject $validator;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->userService = new UserService(
            $this->userRepository,
            $this->entityManager,
            $this->validator
        );
    }

    public function testGetAllUsersAsRoot(): void
    {
        $rootUser = $this->createUser(1, 'root', 'admin', 'pass123', 'root');
        $users = [
            $this->createUser(1, 'root', 'admin', 'pass123', 'root'),
            $this->createUser(2, 'user1', 'phone1', 'pass456', 'user'),
        ];

        $this->userRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($users);

        $result = $this->userService->getAllUsers($rootUser);

        $this->assertTrue($result->success);
        $this->assertCount(2, $result->users);
        $this->assertInstanceOf(UserDto::class, $result->users[0]);
    }

    public function testGetAllUsersAsRegularUser(): void
    {
        $regularUser = $this->createUser(2, 'user1', 'phone1', 'pass456', 'user');

        $this->userRepository
            ->expects($this->never())
            ->method('findAll');

        $result = $this->userService->getAllUsers($regularUser);

        $this->assertTrue($result->success);
        $this->assertCount(1, $result->users);
        $this->assertEquals('user1', $result->users[0]->login);
    }

    public function testGetUserByIdSuccess(): void
    {
        $user = $this->createUser(1, 'test', 'phone', 'pass', 'user');
        $currentUser = $user;

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($user);

        $result = $this->userService->getUserById(1, $currentUser);

        $this->assertTrue($result->success);
        $this->assertEquals('test', $result->data->login);
    }

    public function testGetUserByIdNotFound(): void
    {
        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $result = $this->userService->getUserById(999, null);

        $this->assertFalse($result->success);
        $this->assertEquals('User not found', $result->error);
    }

    public function testGetUserByIdAccessDenied(): void
    {
        $user = $this->createUser(1, 'test', 'phone', 'pass', 'user');
        $currentUser = $this->createUser(2, 'other', 'phone2', 'pass2', 'user');

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($user);

        $result = $this->userService->getUserById(1, $currentUser);

        $this->assertFalse($result->success);
        $this->assertEquals('Access denied', $result->error);
    }

    public function testCreateUserSuccess(): void
    {
        $userDto = new UserDto(null, 'newuser', 'phone123', 'pass123', 'user');
        $rootUser = $this->createUser(1, 'root', 'admin', 'pass123', 'root');

        $violations = $this->createMock(ConstraintViolationListInterface::class);
        $violations->method('count')->willReturn(0);

        $this->validator
            ->expects($this->once())
            ->method('validate')
            ->willReturn($violations);

        $this->entityManager
            ->expects($this->once())
            ->method('persist');

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->userService->createUser($userDto, $rootUser);

        $this->assertTrue($result->success);
        $this->assertEquals('newuser', $result->data->login);
    }

    public function testCreateUserMissingRequiredFields(): void
    {
        $userDto = new UserDto(null, null, 'phone123', 'pass123', 'user');

        $result = $this->userService->createUser($userDto, null);

        $this->assertFalse($result->success);
        $this->assertStringContains('Missing required fields', $result->error);
    }

    public function testUpdateUserSuccess(): void
    {
        $user = $this->createUser(1, 'olduser', 'oldphone', 'oldpass', 'user');
        $userDto = new UserDto(1, 'newuser', 'newphone', 'newpass', 'user');

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($user);

        $violations = $this->createMock(ConstraintViolationListInterface::class);
        $violations->method('count')->willReturn(0);

        $this->validator
            ->expects($this->once())
            ->method('validate')
            ->willReturn($violations);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->userService->updateUser(1, $userDto, $user);

        $this->assertTrue($result->success);
    }

    public function testUpdateUserNotFound(): void
    {
        $userDto = new UserDto(999, 'newuser', 'newphone', 'newpass', 'user');

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $result = $this->userService->updateUser(999, $userDto, null);

        $this->assertFalse($result->success);
        $this->assertEquals('User not found', $result->error);
    }

    public function testDeleteUserSuccess(): void
    {
        $user = $this->createUser(1, 'test', 'phone', 'pass', 'user');
        $rootUser = $this->createUser(2, 'root', 'admin', 'adminpass', 'root');

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($user);

        $this->entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($user);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->userService->deleteUser(1, $rootUser);

        $this->assertTrue($result->success);
        $this->assertEquals('User deleted successfully', $result->message);
    }

    public function testDeleteUserAccessDenied(): void
    {
        $regularUser = $this->createUser(1, 'user', 'phone', 'pass', 'user');

        $result = $this->userService->deleteUser(1, $regularUser);

        $this->assertFalse($result->success);
        $this->assertEquals('Access denied. Only root users can delete.', $result->error);
    }

    private function createUser(int $id, string $login, string $phone, string $pass, string $role): User
    {
        $user = new User();
        $user->setLogin($login)
             ->setPhone($phone)
             ->setPass($pass)
             ->setRole($role);

        $reflection = new \ReflectionClass($user);
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($user, $id);

        return $user;
    }
}