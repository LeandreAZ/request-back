<?php

namespace App\Service;

use App\Dto\AnswerInput;
use App\Entity\Riddle;
use App\Enum\RiddleType;
use App\Repository\ChoiceRepository;
use Location\Coordinate;
use Location\Distance\Haversine;

use function Symfony\Component\String\u;

final class AnswerChecker
{
    private const int GPS_TOLERANCE_METERS = 30;

    public function __construct(private readonly ChoiceRepository $choiceRepository)
    {
    }

    public function isCorrect(Riddle $riddle, AnswerInput $input): bool
    {
        return match ($riddle->getType()) {
            RiddleType::TEXT => null !== $input->answer && $this->normalize($input->answer) === $this->normalize((string) $riddle->getSolution()),
            RiddleType::QR_CODE => null !== $input->answer && trim($input->answer) === trim((string) $riddle->getSolution()),
            RiddleType::MULTIPLE_CHOICE => $this->isCorrectChoice($riddle, $input->choiceId),
            RiddleType::GPS => $this->isNear($riddle, $input->latitude, $input->longitude),
            null => false,
        };
    }

    private function isCorrectChoice(Riddle $riddle, ?int $choiceId): bool
    {
        $choice = null === $choiceId ? null : $this->choiceRepository->find($choiceId);

        return null !== $choice && $choice->getRiddleId() === $riddle && true === $choice->isCorrect();
    }

    private function isNear(Riddle $riddle, ?float $latitude, ?float $longitude): bool
    {
        if (null === $latitude || null === $longitude || null === $riddle->getLatitude() || null === $riddle->getLongitude()) {
            return false;
        }

        $player = new Coordinate($latitude, $longitude);
        $target = new Coordinate((float) $riddle->getLatitude(), (float) $riddle->getLongitude());

        return $player->getDistance($target, new Haversine()) <= self::GPS_TOLERANCE_METERS;
    }

    private function normalize(string $value): string
    {
        return u($value)->ascii()->lower()->collapseWhitespace()->trim()->toString();
    }
}
