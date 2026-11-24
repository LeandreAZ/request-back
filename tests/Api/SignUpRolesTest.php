<?php

namespace App\Tests\Api;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Rôles enregistrés en base à l'inscription : joueur depuis le front (API), joueur et concepteur depuis le back.
 */
class SignUpRolesTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const EMAIL = 'contributor@example.test';
    private const PASSWORD = 'PlayerQuest2026!';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testSignUpFromTheFrontStoresRoleUser(): void
    {
        $this->signUpFromApi();

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['ROLE_USER'], $this->storedRoles());
    }

    public function testSignUpFromTheFrontIgnoresTheRolesSentByTheClient(): void
    {
        $this->signUpFromApi(['roles' => ['ROLE_ADMIN']]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['ROLE_USER'], $this->storedRoles());
    }

    public function testSignUpFromTheBackStoresBothRoles(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->filter('form[name="registration_form"]')->form([
            'registration_form[firstName]' => 'Nina',
            'registration_form[lastName]' => 'Durand',
            'registration_form[email]' => self::EMAIL,
            'registration_form[plainPassword]' => self::PASSWORD,
            'registration_form[agreeTerms]' => true,
        ]);
        $this->client->submit($form);

        $this->assertResponseRedirects();
        $this->assertSame(['ROLE_USER', 'ROLE_DESIGNER'], $this->storedRoles());
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function signUpFromApi(array $extra = []): void
    {
        $this->client->request('POST', '/api/users', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
        ], content: json_encode([
            'email' => self::EMAIL,
            'firstName' => 'Demo',
            'lastName' => 'Demo',
            'plainPassword' => self::PASSWORD,
            ...$extra,
        ], \JSON_THROW_ON_ERROR));
    }

    /**
     * Les rôles tels qu'ils sont en base : getRoles() ajoute toujours ROLE_USER à la volée.
     *
     * @return list<string>
     */
    private function storedRoles(): array
    {
        /** @var Connection $connection */
        $connection = static::getContainer()->get(Connection::class);
        $roles = $connection->fetchOne('SELECT roles FROM "user" WHERE email = ?', [self::EMAIL]);

        return json_decode((string) $roles, true, flags: \JSON_THROW_ON_ERROR);
    }
}
