<?php

namespace App\Validator;

use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

/**
 * Règle commune à tout mot de passe choisi (même règle que le front) :
 * au moins 12 caractères, une majuscule et un caractère spécial.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
class StrongPassword extends Constraint
{
    public const MIN_LENGTH = 12;

    public string $message = 'Le mot de passe doit contenir au moins 12 caractères, une majuscule et un caractère spécial.';

    /**
     * @param string[]|null $groups
     */
    #[HasNamedArguments]
    public function __construct(?string $message = null, ?array $groups = null, mixed $payload = null)
    {
        parent::__construct(null, $groups, $payload);

        $this->message = $message ?? $this->message;
    }
}
