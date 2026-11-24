<?php

namespace App\Tests\Api;

use App\Factory\UserFactory;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Le rôle concepteur est donné à la connexion au back (pas à celle de l'API du front), une seule fois.
 */
class FirstLoginRoleTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const EMAIL = 'contributor@example.test';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testWebLoginGivesRoleDesignerToAPlayer(): void
    {
        UserFactory::createOne(['email' => self::EMAIL, 'roles' => ['ROLE_USER']]);

        $this->loginFromTheBack();

        $this->assertResponseRedirects();
        $this->assertSame(['ROLE_USER', 'ROLE_DESIGNER'], $this->storedRoles());
    }

    public function testApiLoginDoesNotGiveRoleDesigner(): void
    {
        UserFactory::createOne(['email' => self::EMAIL, 'roles' => ['ROLE_USER']]);

        $this->loginFromApi();

        $this->assertResponseIsSuccessful();
        $this->assertSame(['ROLE_USER'], $this->storedRoles());
    }

    public function testASecondWebLoginChangesNothing(): void
    {
        UserFactory::createOne(['email' => self::EMAIL, 'roles' => ['ROLE_USER']]);

        $this->loginFromTheBack();
        $this->client->restart();
        $this->loginFromTheBack();

        $this->assertSame(['ROLE_USER', 'ROLE_DESIGNER'], $this->storedRoles());
    }

    private function loginFromApi(): void
    {
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => self::EMAIL,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], \JSON_THROW_ON_ERROR));
    }

    private function loginFromTheBack(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form')->first()->form([
            'email' => self::EMAIL,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ]);
        $this->client->submit($form);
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
