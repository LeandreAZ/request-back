<?php

namespace App\Validator;

use App\Entity\Participate;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class NotOwnTeamHuntValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NotOwnTeamHunt) {
            throw new UnexpectedTypeException($constraint, NotOwnTeamHunt::class);
        }
        if (!$value instanceof Participate) {
            throw new UnexpectedValueException($value, Participate::class);
        }

        $user = $value->getParticipant();
        $designerTeam = $value->getHunt()?->getTeam();

        if (null === $user || null === $designerTeam) {
            return;
        }

        foreach ($user->getBelongs() as $belong) {
            if ($belong->getTeam() === $designerTeam) {
                $this->context->buildViolation($constraint->message)
                    ->atPath('hunt')
                    ->addViolation();

                return;
            }
        }
    }
}
