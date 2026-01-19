<?php

namespace App\Tests\Feature\Api\V1;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;

class LoginControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        
        $this->clearDatabase();
        $this->createTestUsers();
    }

    public function testLoginSuccess(): void
    {
        $loginData = [
            'login' => 'testuser',
            'password' => 'testpass'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $responseData);
        $this->assertArrayHasKey('user', $responseData);
        
        $userData = $responseData['user'];
        $this->assertArrayHasKey('id', $userData);
        $this->assertArrayHasKey('login', $userData);
        $this->assertArrayHasKey('phone', $userData);
        $this->assertArrayNotHasKey('pass', $userData);
        
        $this->assertEquals('testuser', $userData['login']);
        $this->assertEquals('testphone', $userData['phone']);
    }

    public function testLoginSuccessRoot(): void
    {
        $loginData = [
            'login' => 'root',
            'password' => 'adminpass'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('root_token_123', $responseData['token']);
        $this->assertEquals('root', $responseData['user']['login']);
    }

    public function testLoginInvalidCredentials(): void
    {
        $loginData = [
            'login' => 'testuser',
            'password' => 'wrongpassword'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertEquals('Invalid credentials', $responseData['error']);
    }

    public function testLoginUserNotFound(): void
    {
        $loginData = [
            'login' => 'nonexistent',
            'password' => 'password'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('Invalid credentials', $responseData['error']);
    }

    public function testLoginMissingFields(): void
    {
        $loginData = [
            'login' => 'testuser'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
    }

    public function testLoginEmptyFields(): void
    {
        $loginData = [
            'login' => '',
            'password' => ''
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertStringContains('required', $responseData['error']);
    }

    public function testLoginInvalidJson(): void
    {
        $this->client->request('POST', '/v1/api/login', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], 'invalid json');

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('Invalid JSON', $responseData['error']);
    }

    public function testLoginNoContentType(): void
    {
        $loginData = [
            'login' => 'testuser',
            'password' => 'testpass'
        ];

        $this->client->request('POST', '/v1/api/login', [], [], [], json_encode($loginData));

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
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
}