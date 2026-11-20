<?php

namespace App\Tests\Api;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\CompeteFactory;
use App\Factory\CrewFactory;
use App\Factory\HuntFactory;
use App\Factory\JoinFactory;
use App\Factory\ParticipateFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Une équipe est verrouillée dès qu'un de ses membres a commencé la chasse : l'API le dit au front avec isLocked.
 */
class CrewLockTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private string $token;
    private Hunt $hunt;
    private User $member;

    /**
     * @throws \JsonException
     */
    public function testNewCrewIsNotLocked(): void
    {
        $this->createCrew('Les Renards');

        $crew = $this->get('/crew');

        $this->assertFalse($crew['isLocked']);
    }

    /**
     * @throws \JsonException
     */
    public function testCrewIsLockedOnceAMemberStartedTheHunt(): void
    {
        $this->createCrew('Les Renards');
        $this->startHunt($this->member);

        $crew = $this->get('/crew');

        $this->assertTrue($crew['isLocked']);
    }

    /**
     * @throws \JsonException
     */
    public function testCrewListTellsWhichCrewsAreLocked(): void
    {
        $this->createCrew('Les Renards');
        $this->startHunt($this->member);
        $this->addCrew('Les Hiboux');

        $crews = $this->get('/crews');

        $isLocked = [];
        foreach ($crews['member'] as $crew) {
            $isLocked[$crew['label']] = $crew['isLocked'];
        }
        $this->assertTrue($isLocked['Les Renards']);
        $this->assertFalse($isLocked['Les Hiboux']);
    }

    /**
     * chasse en équipe ouverte, et une équipe de 2 joueurs : le fondateur (connecté) et un membre.
     *
     * @throws \JsonException
     */
    private function createCrew(string $label): void
    {
        $this->client = static::createClient();
        $this->hunt = HuntFactory::new()->team()->create([
            'available' => true,
            'dateStart' => new \DateTimeImmutable('-1 day'),
            'dateEnd' => new \DateTimeImmutable('+1 day'),
        ]);

        $founder = UserFactory::createOne(['email' => 'contributor@example.test']);
        $this->member = UserFactory::createOne();
        $crew = $this->addCrew($label, $founder);
        JoinFactory::createOne(['crew' => $crew, 'participant' => $this->member]);

        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'contributor@example.test',
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], \JSON_THROW_ON_ERROR));
        $this->token = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['token'];
    }

    /**
     * une équipe de la chasse, avec son fondateur comme membre.
     */
    private function addCrew(string $label, ?User $founder = null): Crew
    {
        $founder ??= UserFactory::createOne();
        $crew = CrewFactory::createOne(['label' => $label, 'founder' => $founder]);
        JoinFactory::createOne(['crew' => $crew, 'participant' => $founder]);
        CompeteFactory::createOne(['crew' => $crew, 'hunt' => $this->hunt]);

        return $crew;
    }

    /**
     * le joueur a commencé la chasse : il a une participation.
     */
    private function startHunt(User $player): void
    {
        ParticipateFactory::createOne([
            'participant' => $player,
            'hunt' => $this->hunt,
            'participationStatus' => ParticipationStatus::IN_PROGRESS,
            'currentRiddle' => 1,
            'currentTime' => 0,
            'currentMalus' => 0,
            'score' => 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function get(string $path): array
    {
        $this->client->request('GET', '/api/hunts/'.$this->hunt->getId().$path, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->token,
        ]);
        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
