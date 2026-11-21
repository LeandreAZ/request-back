<?php

namespace App\Tests\Api;

use App\Entity\User;
use App\Factory\UserFactory;
use App\Story\GameProgressStory;
use App\Story\RiddleGameStory;
use App\Story\UserTeamHuntStory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class CrewTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use Factories;
    use ResetDatabase;

    private const string CODE = 'CrewQuest2026!';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // le rallye finit le 30/11 dans les fixtures, on fige la date pour que les tests tiennent
        static::mockTime('2026-11-15 10:00:00');

        UserTeamHuntStory::load();
        RiddleGameStory::load();
        GameProgressStory::load();
    }

    public function testCreateACrew(): void
    {
        $crew = $this->createCrew();

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('Les Navigateurs', $crew['label']);
        $this->assertTrue($crew['isFounder']);
    }

    /**
     * @return array<string, mixed>
     */
    private function createCrew(): array
    {
        return $this->call('claire', 'POST', '/api/hunts/'.UserTeamHuntStory::get('huntCentreVille')->getId().'/crews', ['label' => 'Les Navigateurs', 'password' => self::CODE]);
    }

    private function user(string $name): User
    {
        return UserTeamHuntStory::get($name);
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    private function call(string $player, string $method, string $uri, ?array $body = null): array
    {
        $password = \in_array($player, ['claire', 'hugo'], true) ? 'DesignQuest2026!' : UserFactory::DEFAULT_PASSWORD;
        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => $this->user($player)->getEmail(),
            'password' => $password,
        ], \JSON_THROW_ON_ERROR));
        $token = $this->decode()['token'];

        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'PATCH' === $method ? 'application/merge-patch+json' : 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));

        return $this->decode();
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(): array
    {
        $content = (string) $this->client->getResponse()->getContent();

        return '' === $content ? [] : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
    }
}
