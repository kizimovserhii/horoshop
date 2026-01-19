<?php

namespace App\Tests;

use App\Entity\User;
use App\Tests\Fixtures\UserFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase as BaseWebTestCase;
use Doctrine\ORM\EntityManagerInterface;

abstract class WebTestCase extends BaseWebTestCase
{
    protected $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        
        $this->clearDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        
        if ($this->entityManager) {
            $this->entityManager->close();
        }
    }

    protected function clearDatabase(): void
    {
        $users = $this->entityManager->getRepository(User::class)->findAll();
        foreach ($users as $user) {
            $this->entityManager->remove($user);
        }
        $this->entityManager->flush();
    }

    protected function createAndPersistUser(User $user): User
    {
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    protected function createTestUsers(): array
    {
        $rootUser = $this->createAndPersistUser(UserFixtures::createRootUser());
        $regularUser = $this->createAndPersistUser(UserFixtures::createRegularUser());
        
        return [$rootUser, $regularUser];
    }

    protected function getAuthHeaders(string $token): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer ' . $token];
    }

    protected function getJsonHeaders(): array
    {
        return ['CONTENT_TYPE' => 'application/json'];
    }

    protected function makeJsonRequest(
        string $method,
        string $uri,
        array $data = [],
        string $token = null
    ): void {
        $headers = $this->getJsonHeaders();
        
        if ($token) {
            $headers = array_merge($headers, $this->getAuthHeaders($token));
        }

        $this->client->request(
            $method,
            $uri,
            [],
            [],
            $headers,
            json_encode($data)
        );
    }

    protected function getResponseData(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true);
    }

    protected function assertJsonResponse(): array
    {
        $response = $this->client->getResponse();
        $this->assertJson($response->getContent());
        return $this->getResponseData();
    }

    protected function assertSuccessResponse(): array
    {
        $this->assertResponseIsSuccessful();
        return $this->assertJsonResponse();
    }

    protected function assertErrorResponse(int $expectedStatusCode, string $expectedErrorKey = 'error'): array
    {
        $this->assertResponseStatusCodeSame($expectedStatusCode);
        $data = $this->assertJsonResponse();
        $this->assertArrayHasKey($expectedErrorKey, $data);
        return $data;
    }
}