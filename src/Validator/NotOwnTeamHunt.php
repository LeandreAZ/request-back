<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
class NotOwnTeamHunt extends Constraint
{
    public string $message = 'Vous ne pouvez pas participer à une chasse conçue par votre propre équipe...';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
