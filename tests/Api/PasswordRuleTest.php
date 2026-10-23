<?php

namespace App\Tests\Api;

use App\Factory\UserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Règle de mot de passe appliquée par l'API (même règle que le formulaire d'inscription du front).
 */
class PasswordRuleTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const MESSAGE = 'Le mot de passe doit contenir au moins 12 caractères, une majuscule et un caractère spécial.';

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPasswords(): iterable
    {
        yield 'trop court' => ['Abcdefghij!'];
        yield 'sans majuscule' => ['playerquest2026!'];
        yield 'sans caractère spécial' => ['PlayerQuest2026'];
    }

    #[DataProvider('invalidPasswords')]
    public function testSignUpRefusesWeakPassword(string $password): void
    {
        $client = static::createClient();
        $data = $this->json($client, 'POST', '/api/users', $this->signUp($password));

        $this->assertResponseStatusCodeSame(422);
        $this->assertPasswordViolation($data);
        UserFactory::assert()->notExists(['email' => 'contributor@example.test']);
    }

    public function testSignUpAcceptsValidPassword(): void
    {
        $client = static::createClient();
        $this->json($client, 'POST', '/api/users', $this->signUp('PlayerQuest2026!'));

        $this->assertResponseStatusCodeSame(201);
        UserFactory::assert()->exists(['email' => 'contributor@example.test']);
    }

    public function testProfileUpdateRefusesWeakPassword(): void
    {
        $client = static::createClient();
        UserFactory::createOne(['email' => 'contributor@example.test']);
        $token = $this->login($client, 'contributor@example.test', UserFactory::DEFAULT_PASSWORD);

        $data = $this->json($client, 'PATCH', '/api/me', ['plainPassword' => 'court'], $token);

        $this->assertResponseStatusCodeSame(422);
        $this->assertPasswordViolation($data);
    }

    public function testLoginIsNotAffectedByTheRule(): void
    {
        $client = static::createClient();
        // compte créé avant la règle : son ancien mot de passe doit continuer à fonctionner
        UserFactory::createOne(['email' => 'contributor@example.test', 'password' => 'ancien']);

        $this->assertNotEmpty($this->login($client, 'contributor@example.test', 'ancien'));
    }

    /**
     * @return array<string, string>
     */
    private function signUp(string $password): array
    {
        return [
            'email' => 'contributor@example.test',
            'firstName' => 'Demo',
            'lastName' => 'Demo',
            'plainPassword' => $password,
        ];
    }

    private function login(KernelBrowser $client, string $email, string $password): string
    {
        $data = $this->json($client, 'POST', '/api/login', ['email' => $email, 'password' => $password]);
        $this->assertResponseIsSuccessful();
        $this->assertIsString($data['token'] ?? null);

        return $data['token'];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function json(KernelBrowser $client, string $method, string $uri, array $body, ?string $token = null): array
    {
        $client->request($method, $uri, server: array_filter([
            // la connexion attend du JSON simple, les ressources de l'API du JSON-LD (comme le front)
            'CONTENT_TYPE' => match (true) {
                'PATCH' === $method => 'application/merge-patch+json',
                '/api/login' === $uri => 'application/json',
                default => 'application/ld+json',
            },
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => null === $token ? null : 'Bearer '.$token,
        ]), content: json_encode($body, \JSON_THROW_ON_ERROR));

        $content = (string) $client->getResponse()->getContent();

        return '' === $content ? [] : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function assertPasswordViolation(array $data): void
    {
        $this->assertContains(
            ['propertyPath' => 'plainPassword', 'message' => self::MESSAGE],
            array_map(
                fn (array $violation) => ['propertyPath' => $violation['propertyPath'], 'message' => $violation['message']],
                $data['violations'] ?? [],
            ),
        );
    }
}
