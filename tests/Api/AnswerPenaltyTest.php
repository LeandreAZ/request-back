<?php

namespace App\Tests\Api;

use App\Entity\Hunt;
use App\Enum\ParticipationStatus;
use App\Enum\RiddleType;
use App\Factory\HuntFactory;
use App\Factory\ParticipateFactory;
use App\Factory\PlayFactory;
use App\Factory\RiddleFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Une mauvaise réponse n'est pénalisée que si le joueur peut deviner (texte, QCM) :
 * pour un QR code ou un GPS, seul le temps continue de courir.
 */
class AnswerPenaltyTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const float LATITUDE = 49.243100;
    private const float LONGITUDE = 4.062900;

    private KernelBrowser $client;
    private string $token;
    private Hunt $hunt;

    public function testWrongTextAnswerAddsMalusAndAttempt(): void
    {
        $this->startHunt(['type' => RiddleType::TEXT, 'malus' => 30, 'solution' => 'cantine']);

        $result = $this->answer(['answer' => 'bibliothèque']);

        $this->assertFalse($result['correct']);
        $this->assertSame(30, $result['currentMalus']);
        $this->assertSame(1, $result['currentRiddle']);
        $this->assertSame(1, $this->attempts());
    }

    public function testWrongGpsAnswerAddsNeitherMalusNorAttempt(): void
    {
        $this->startHunt(['type' => RiddleType::GPS, 'latitude' => self::LATITUDE, 'longitude' => self::LONGITUDE]);

        $result = $this->answer(['latitude' => 0.0, 'longitude' => 0.0]);

        $this->assertFalse($result['correct']);
        $this->assertSame(0, $result['currentMalus']);
        $this->assertSame(1, $result['currentRiddle']);
        $this->assertSame(0, $this->attempts());
    }

    public function testGpsRiddleCanBeTriedAgainAfterAWrongAnswer(): void
    {
        $this->startHunt(['type' => RiddleType::GPS, 'latitude' => self::LATITUDE, 'longitude' => self::LONGITUDE]);

        $this->answer(['latitude' => 0.0, 'longitude' => 0.0]);
        $result = $this->answer(['latitude' => self::LATITUDE, 'longitude' => self::LONGITUDE]);

        $this->assertTrue($result['correct']);
        $this->assertSame(0, $result['currentMalus']);
        $this->assertSame(2, $result['currentRiddle']);
        $this->assertSame(1, $this->attempts());
    }

    public function testWrongQrCodeAnswerAddsNeitherMalusNorAttempt(): void
    {
        $this->startHunt(['type' => RiddleType::QR_CODE, 'solution' => 'RQ-M-2026-03']);

        $result = $this->answer(['answer' => 'RQ-M-0000-00']);

        $this->assertFalse($result['correct']);
        $this->assertSame(0, $result['currentMalus']);
        $this->assertSame(0, $this->attempts());
    }

    public function testCurrentRiddleExposesHasPenalty(): void
    {
        $this->startHunt(['type' => RiddleType::GPS, 'latitude' => self::LATITUDE, 'longitude' => self::LONGITUDE]);

        $this->client->request('GET', '/api/hunts/'.$this->hunt->getId().'/riddle', server: $this->headers());
        $riddle = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        $this->assertResponseIsSuccessful();
        $this->assertArrayHasKey('hasPenalty', $riddle);
        $this->assertFalse($riddle['hasPenalty']);
    }

    /**
     * chasse en cours sur sa 1re énigme (chrono lancé), suivie d'une 2e énigme texte.
     *
     * @param array<string, mixed> $riddle attributs de la 1re énigme
     */
    private function startHunt(array $riddle): void
    {
        $this->client = static::createClient();
        $this->hunt = HuntFactory::createOne([
            'isIndividual' => true,
            'available' => true,
            'dateStart' => new \DateTimeImmutable('-1 day'),
            'dateEnd' => new \DateTimeImmutable('+1 day'),
        ]);
        RiddleFactory::createOne([
            'hunt' => $this->hunt,
            'riddleOrder' => 1,
            'malus' => 0,
            'solution' => null,
            'latitude' => null,
            'longitude' => null,
            ...$riddle,
        ]);
        RiddleFactory::createOne(['hunt' => $this->hunt, 'riddleOrder' => 2, 'type' => RiddleType::TEXT, 'solution' => 'fin']);

        $player = UserFactory::createOne(['email' => 'contributor@example.test']);
        ParticipateFactory::createOne([
            'participant' => $player,
            'hunt' => $this->hunt,
            'participationStatus' => ParticipationStatus::IN_PROGRESS,
            'currentRiddle' => 1,
            'currentTime' => 0,
            'currentMalus' => 0,
            'score' => 0,
            'lastTimeCheckpoint' => new \DateTimeImmutable('-10 seconds'),
        ]);

        $this->client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => 'contributor@example.test',
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], \JSON_THROW_ON_ERROR));
        $this->token = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['token'];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function answer(array $body): array
    {
        $this->client->request('POST', '/api/hunts/'.$this->hunt->getId().'/answer', server: $this->headers(), content: json_encode($body, \JSON_THROW_ON_ERROR));
        $this->assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * tentatives enregistrées sur la 1re énigme.
     */
    private function attempts(): ?int
    {
        $riddle = RiddleFactory::repository()->findOneBy(['hunt' => $this->hunt, 'riddleOrder' => 1]);

        return PlayFactory::repository()->findOneBy(['riddle' => $riddle])?->getAttempts();
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->token,
        ];
    }
}
