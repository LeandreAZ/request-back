<?php

namespace App\Tests\Api;

use App\Entity\User;
use App\Factory\CrewFactory;
use App\Factory\JoinFactory;
use App\Factory\UserFactory;
use App\Story\GameProgressStory;
use App\Story\RiddleGameStory;
use App\Story\UserTeamHuntStory;
use PHPUnit\Framework\Attributes\DataProvider;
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
    private string $crewUri;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // le rallye finit le 30/11 dans les fixtures, on fige la date pour que les tests tiennent
        static::mockTime('2026-11-15 10:00:00');

        UserTeamHuntStory::load();
        RiddleGameStory::load();
        GameProgressStory::load();

        $this->crewUri = '/api/hunts/'.UserTeamHuntStory::get('huntCentreVille')->getId().'/crew';
    }

    public function testCreateACrew(): void
    {
        $crew = $this->createCrew();

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame('Les Navigateurs', $crew['label']);
        $this->assertTrue($crew['isFounder']);
    }

    public function testJoinWithTheRightCode(): void
    {
        $crew = $this->join('hugo', $this->createCrew()['id'], self::CODE);

        $this->assertResponseStatusCodeSame(200);
        $this->assertCount(2, $crew['members']);
    }

    public function testJoinWithAWrongCode(): void
    {
        $this->join('hugo', $this->createCrew()['id'], 'MauvaisCode');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testJoinWhenFull(): void
    {
        $crewId = $this->createCrew()['id'];
        // claire + 3 joueurs, l'équipe est pleine (4 max)
        foreach (UserFactory::createMany(3) as $player) {
            JoinFactory::createOne(['participant' => $player, 'crew' => CrewFactory::repository()->find($crewId)]);
        }

        $this->join('hugo', $crewId, self::CODE);

        $this->assertResponseStatusCodeSame(409);
    }

    public function testLeave(): void
    {
        $this->join('hugo', $this->createCrew()['id'], self::CODE);

        $this->call('hugo', 'DELETE', $this->crewUri);
        $this->assertResponseStatusCodeSame(204);

        $this->call('hugo', 'GET', $this->crewUri);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testUpdateLabelAndCode(): void
    {
        $crewId = $this->createCrew()['id'];

        $crew = $this->call('claire', 'PATCH', $this->crewUri, ['label' => 'Les Grands Navigateurs', 'password' => 'NouveauCode2026']);
        $this->assertResponseStatusCodeSame(200);
        $this->assertSame('Les Grands Navigateurs', $crew['label']);

        $this->join('hugo', $crewId, 'NouveauCode2026');
        $this->assertResponseStatusCodeSame(200);
    }

    public function testRemoveAMember(): void
    {
        $this->join('hugo', $this->createCrew()['id'], self::CODE);

        $this->call('claire', 'DELETE', $this->crewUri.'/members/'.$this->user('hugo')->getId());
        $this->assertResponseStatusCodeSame(204);

        $this->call('hugo', 'GET', $this->crewUri);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testTransferFounder(): void
    {
        $this->join('hugo', $this->createCrew()['id'], self::CODE);

        $crew = $this->call('claire', 'POST', $this->crewUri.'/founder', ['userId' => $this->user('hugo')->getId()]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame($this->user('hugo')->getId(), $crew['founder']['id']);
    }

    // les explorateurs ont fini la chasse, leur équipe est verrouillée
    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function lockedChanges(): iterable
    {
        yield 'update' => ['lucas', 'PATCH', '', false];
        yield 'remove a member' => ['lucas', 'DELETE', '/members/{emma}', false];
        yield 'transfer founder' => ['lucas', 'POST', '/founder', true];
        yield 'leave' => ['emma', 'DELETE', '', false];
    }

    #[DataProvider('lockedChanges')]
    public function testLockedCrewRefusesEachChange(string $player, string $method, string $path, bool $sendEmma): void
    {
        $emmaId = $this->user('emma')->getId();
        $body = match (true) {
            $sendEmma => ['userId' => $emmaId],
            'PATCH' === $method => ['label' => 'Les Aventuriers'],
            default => null,
        };

        $this->call($player, $method, $this->crewUri.str_replace('{emma}', (string) $emmaId, $path), $body);

        $this->assertResponseStatusCodeSame(409);
    }

    public function testCrewLeaderboard(): void
    {
        $this->client->request('GET', '/api/hunts/'.UserTeamHuntStory::get('huntCentreVille')->getId().'/crews/leaderboard', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['Les Explorateurs', 'Les Curieux'], array_column($this->decode()['member'], 'label'));
    }

    /**
     * @return array<string, mixed>
     */
    private function createCrew(): array
    {
        return $this->call('claire', 'POST', '/api/hunts/'.UserTeamHuntStory::get('huntCentreVille')->getId().'/crews', ['label' => 'Les Navigateurs', 'password' => self::CODE]);
    }

    /**
     * @return array<string, mixed>
     */
    private function join(string $player, int $crewId, string $code): array
    {
        return $this->call($player, 'POST', '/api/hunts/'.UserTeamHuntStory::get('huntCentreVille')->getId().'/crews/'.$crewId.'/members', ['password' => $code]);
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
