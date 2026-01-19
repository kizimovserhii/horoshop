<?php

namespace App\Tests\Feature\Api\V1;

use App\Entity\User;
use App\Tests\WebTestCase;
use App\Tests\Fixtures\UserFixtures;
use Symfony\Component\HttpFoundation\Response;

class UsersControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createTestUsers();
    }

    public function testGetAllUsersAsRoot(): void
    {
        $this->client->request('GET', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($responseData);
        $this->assertGreaterThan(0, count($responseData));
        
        foreach ($responseData as $user) {
            $this->assertArrayHasKey('id', $user);
            $this->assertArrayHasKey('login', $user);
            $this->assertArrayHasKey('phone', $user);
            $this->assertArrayNotHasKey('pass', $user);
        }
    }

    public function testGetAllUsersAsRegularUser(): void
    {
        $this->client->request('GET', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer user_token_456'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($responseData);
        $this->assertCount(1, $responseData);
    }

    public function testGetAllUsersUnauthorized(): void
    {
        $this->client->request('GET', '/v1/api/users');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetUserByIdSuccess(): void
    {
        $user = $this->getTestUser('testuser');
        
        $this->client->request('GET', '/v1/api/users/' . $user->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer user_token_456'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals($user->getLogin(), $responseData['login']);
        $this->assertEquals($user->getPhone(), $responseData['phone']);
        $this->assertEquals($user->getPass(), $responseData['pass']);
        $this->assertArrayNotHasKey('id', $responseData);
    }

    public function testGetUserByIdNotFound(): void
    {
        $this->client->request('GET', '/v1/api/users/999', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testCreateUserSuccess(): void
    {
        $userData = [
            'login' => 'newuser',
            'phone' => 'phone123',
            'pass' => 'pass123'
        ];

        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123',
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($userData));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals('newuser', $responseData['login']);
        $this->assertEquals('phone123', $responseData['phone']);
        $this->assertEquals('pass123', $responseData['pass']);
    }

    public function testCreateUserMissingRequiredFields(): void
    {
        $userData = [
            'login' => 'newuser'
        ];

        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123',
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($userData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
    }

    public function testCreateUserInvalidJson(): void
    {
        $this->client->request('POST', '/v1/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123',
            'CONTENT_TYPE' => 'application/json'
        ], 'invalid json');

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('Invalid JSON', $responseData['error']);
    }

    public function testUpdateUserSuccess(): void
    {
        $user = $this->getTestUser('testuser');
        
        $updateData = [
            'login' => 'updated',
            'phone' => 'newphone',
            'pass' => 'newpass'
        ];

        $this->client->request('PUT', '/v1/api/users/' . $user->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer user_token_456',
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($updateData));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals($user->getId(), $responseData['id']);
    }

    public function testUpdateUserMissingRequiredFields(): void
    {
        $user = $this->getTestUser('testuser');
        
        $updateData = [
            'login' => 'updated'
        ];

        $this->client->request('PUT', '/v1/api/users/' . $user->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer user_token_456',
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($updateData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testUpdateUserNotFound(): void
    {
        $updateData = [
            'login' => 'updated',
            'phone' => 'newphone',
            'pass' => 'newpass'
        ];

        $this->client->request('PUT', '/v1/api/users/999', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123',
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($updateData));

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeleteUserSuccess(): void
    {
        $user = $this->getTestUser('testuser');

        $this->client->request('DELETE', '/v1/api/users/' . $user->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('message', $responseData);
    }

    public function testDeleteUserAccessDenied(): void
    {
        $user = $this->getTestUser('testuser');

        $this->client->request('DELETE', '/v1/api/users/' . $user->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer user_token_456'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDeleteUserNotFound(): void
    {
        $this->client->request('DELETE', '/v1/api/users/999', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer root_token_123'
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    private function clearDatabase(): void
    {
        $users = $this->entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }
        $this->entityManager->flush();
    }

    private function createTestUsers(): void
    {
        $rootUser = new User();
        $rootUser->setLogin('root')
                 ->setPhone('admin')
                 ->setPass('adminpass')
                 ->setRole('root');
        
        $this->entityManager->persist($rootUser);

        $regularUser = new User();
        $regularUser->setLogin('testuser')
                    ->setPhone('testphone')
                    ->setPass('testpass')
                    ->setRole('user');
        
        $this->entityManager->persist($regularUser);
        
        $this->entityManager->flush();
    }

    private function getTestUser(string $login): User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['login' => $login]);
    }
}