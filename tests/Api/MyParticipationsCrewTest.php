<?php

namespace App\Tests\Api;

use App\Entity\Hunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\CompeteFactory;
use App\Factory\CrewFactory;
use App\Factory\HuntFactory;
use App\Factory\JoinFactory;
use App\Factory\ParticipateFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * La liste des participations du joueur donne son équipe pour les chasses en équipe, et rien pour les chasses individuelles.
 */
class MyParticipationsCrewTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->player = UserFactory::createOne(['email' => 'contributor@example.test']);
    }

    /**
     * @throws \JsonException
     */
    public function testTeamHuntGivesTheCrewOfThePlayer(): void
    {
        $hunt = $this->participate(HuntFactory::new()->team()->create());
        $crew = $this->joinCrew('Les Renards', $hunt);
        $this->joinCrew('Les Hiboux', $hunt, UserFactory::createOne());

        $participation = $this->participationOf($hunt);

        $this->assertSame('Les Renards', $participation['crewLabel']);
        $this->assertSame($crew, $participation['crewId']);
    }

    /**
     * @throws \JsonException
     */
    public function testIndividualHuntGivesNoCrew(): void
    {
        $hunt = $this->participate(HuntFactory::createOne(['isIndividual' => true]));

        $participation = $this->participationOf($hunt);

        // l'API n'écrit pas les valeurs nulles : le front reçoit un champ absent
        $this->assertNull($participation['crewLabel'] ?? null);
        $this->assertNull($participation['crewId'] ?? null);
    }

    /**
     * @throws \JsonException
     */
    public function testTeamHuntWithoutCrewGivesNoCrew(): void
    {
        $hunt = $this->participate(HuntFactory::new()->team()->create());

        $participation = $this->participationOf($hunt);

        $this->assertNull($participation['crewLabel'] ?? null);
        $this->assertNull($participation['crewId'] ?? null);
    }

    /**
     * les équipes sont lues en une seule requête, quel que soit le nombre de participations.
     *
     * @throws \JsonException
     */
    public function testNoExtraCrewQueryPerParticipation(): void
    {
        $this->addTeamParticipation('Équipe 1');
        $this->addTeamParticipation('Équipe 2');
        $this->addTeamParticipation('Équipe 3');
        $this->participate(HuntFactory::createOne(['isIndividual' => true]));

        $this->assertSame(1, $this->countCrewQueries());
    }

    /**
     * la participation d'une seule chasse ne change pas : pas d'équipe exposée.
     *
     * @throws \JsonException
     */
    public function testSingleParticipationIsUnchanged(): void
    {
        $hunt = $this->participate(HuntFactory::new()->team()->create());
        $this->joinCrew('Les Renards', $hunt);

        $participation = $this->request('/api/hunts/'.$hunt->getId().'/participation');

        $this->assertArrayNotHasKey('crewLabel', $participation);
        $this->assertArrayNotHasKey('crewId', $participation);
    }

    private function participate(Hunt $hunt): Hunt
    {
        ParticipateFactory::createOne([
            'participant' => $this->player,
            'hunt' => $hunt,
            'participationStatus' => ParticipationStatus::IN_PROGRESS,
            'currentRiddle' => 1,
            'currentTime' => 0,
            'currentMalus' => 0,
            'score' => 0,
        ]);

        return $hunt;
    }

    /**
     * une équipe de la chasse dont le membre (par défaut le joueur) fait partie, renvoie son id.
     */
    private function joinCrew(string $label, Hunt $hunt, ?User $member = null): int
    {
        $member ??= $this->player;
        $crew = CrewFactory::createOne(['label' => $label, 'founder' => $member]);
        JoinFactory::createOne(['crew' => $crew, 'participant' => $member]);
        CompeteFactory::createOne(['crew' => $crew, 'hunt' => $hunt]);

        return (int) $crew->getId();
    }

    private function addTeamParticipation(string $crewLabel): void
    {
        $this->joinCrew($crewLabel, $this->participate(HuntFactory::new()->team()->create()));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function participationOf(Hunt $hunt): array
    {
        $participations = $this->request('/api/me/participations')['member'];
        $huntIri = '/api/hunts/'.$hunt->getId();

        foreach ($participations as $participation) {
            if ($huntIri === $participation['hunt'] || $huntIri === ($participation['hunt']['@id'] ?? null)) {
                return $participation;
            }
        }

        $this->fail('Participation introuvable pour la chasse '.$huntIri);
    }

    /**
     * nombre de requêtes sur la table des équipes pendant la lecture des participations.
     *
     * @throws \JsonException
     */
    private function countCrewQueries(): int
    {
        $this->client->enableProfiler();
        $this->assertCount(4, $this->request('/api/me/participations')['member']);

        $profile = $this->client->getProfile();
        $this->assertNotFalse($profile);
        $collector = $profile->getCollector('db');
        $this->assertInstanceOf(DoctrineDataCollector::class, $collector);

        $crewQueries = array_filter(
            $collector->getQueries()['default'] ?? [],
            static fn (array $query): bool => 1 === preg_match('/\bFROM crew\b/i', (string) $query['sql']),
        );

        return \count($crewQueries);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \JsonException
     */
    private function request(string $path): array
    {
        $token = static::getContainer()->get(JWTTokenManagerInterface::class)->create($this->player);
        $this->client->request('GET', $path, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);
        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
