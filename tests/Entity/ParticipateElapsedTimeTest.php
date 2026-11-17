<?php

namespace App\Tests\Entity;

use App\Entity\Participate;
use PHPUnit\Framework\TestCase;

/**
 * Le temps écoulé suit l'horloge pendant une énigme et vaut currentTime entre deux énigmes.
 */
class ParticipateElapsedTimeTest extends TestCase
{
    private const string CHECKPOINT = '2026-11-17 10:00:00';

    public function testEqualsCurrentTimeBetweenTwoRiddles(): void
    {
        $participation = new Participate()
            ->setCurrentTime(100)
            ->setClockReference(new \DateTimeImmutable(self::CHECKPOINT));

        $this->assertFalse($participation->isRiddleRunning());
        $this->assertSame(100, $participation->getElapsedTime());
    }

    public function testGrowsWithTheClockWhileARiddleIsRunning(): void
    {
        $checkpoint = new \DateTimeImmutable(self::CHECKPOINT);
        $participation = new Participate()
            ->setCurrentTime(100)
            ->setLastTimeCheckpoint($checkpoint);

        $this->assertTrue($participation->isRiddleRunning());
        $this->assertSame(130, $participation->setClockReference($checkpoint->modify('+30 seconds'))->getElapsedTime());
        $this->assertSame(195, $participation->setClockReference($checkpoint->modify('+95 seconds'))->getElapsedTime());
    }

    public function testNeverGoesBelowCurrentTime(): void
    {
        $checkpoint = new \DateTimeImmutable(self::CHECKPOINT);
        $participation = new Participate()
            ->setCurrentTime(100)
            ->setLastTimeCheckpoint($checkpoint)
            ->setClockReference($checkpoint->modify('-5 seconds'));

        $this->assertSame(100, $participation->getElapsedTime());
    }
}
