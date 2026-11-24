<?php

namespace App\Tests\Api;

use App\Entity\RefreshToken;
use App\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class RefreshTokenTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string EMAIL = 'contributor@example.test';

    private KernelBrowser $client;

    /**
     * @throws \JsonException
     */
    public function testLoginReturnsATokenAndARefreshToken(): void
    {
        $tokens = $this->login();

        $this->assertNotEmpty($tokens['token']);
        $this->assertNotEmpty($tokens['refresh_token']);
    }

    /**
     * @throws \JsonException
     */
    public function testRefreshGivesANewTokenAndANewRefreshToken(): void
    {
        $tokens = $this->login();

        $this->post('/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);

        $this->assertResponseIsSuccessful();
        $renewed = $this->json();
        $this->assertNotEmpty($renewed['token']);
        $this->assertNotSame($tokens['refresh_token'], $renewed['refresh_token']);
    }

    /**
     * @throws \JsonException
     */
    public function testARefreshTokenCanOnlyBeUsedOnce(): void
    {
        $tokens = $this->login();
        $this->post('/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);

        $this->post('/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);

        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @throws \JsonException
     */
    public function testAnExpiredRefreshTokenIsRefused(): void
    {
        $tokens = $this->login();
        $this->expire($tokens['refresh_token']);

        $this->post('/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);

        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @throws \JsonException
     */
    public function testLogoutInvalidatesTheRefreshToken(): void
    {
        $tokens = $this->login();

        $this->post('/api/token/invalidate', ['refresh_token' => $tokens['refresh_token']]);
        $this->assertResponseIsSuccessful();

        $this->post('/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);
        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function login(): array
    {
        $this->client = static::createClient();
        UserFactory::createOne(['email' => self::EMAIL]);

        $this->post('/api/login', ['email' => self::EMAIL, 'password' => UserFactory::DEFAULT_PASSWORD]);
        $this->assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @param array<string, string> $body
     *
     * @throws \JsonException
     */
    private function post(string $path, array $body): void
    {
        $this->client->request('POST', $path, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function expire(string $refreshToken): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $stored = $entityManager->getRepository(RefreshToken::class)->findOneBy(['refreshToken' => $refreshToken]);
        $stored->setValid(new \DateTime('-1 minute'));
        $entityManager->flush();
    }
}
