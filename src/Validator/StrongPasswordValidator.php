<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

class StrongPasswordValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof StrongPassword) {
            throw new UnexpectedTypeException($constraint, StrongPassword::class);
        }

        // un champ vide est laissé aux contraintes NotBlank (ou signifie « garder le mot de passe actuel »)
        if (null === $value || '' === $value) {
            return;
        }
        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $longEnough = mb_strlen($value) >= StrongPassword::MIN_LENGTH;
        $hasUppercase = 1 === preg_match('/\p{Lu}/u', $value);
        // caractère spécial : ni une lettre, ni un chiffre, ni un espace
        $hasSpecial = 1 === preg_match('/[^\p{L}\p{N}\s]/u', $value);

        if (!$longEnough || !$hasUppercase || !$hasSpecial) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
