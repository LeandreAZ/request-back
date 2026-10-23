<?php

namespace App\Tests\Validator;

use App\Validator\StrongPassword;
use App\Validator\StrongPasswordValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<StrongPasswordValidator>
 */
class StrongPasswordValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): StrongPasswordValidator
    {
        return new StrongPasswordValidator();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validPasswords(): iterable
    {
        yield 'exemple des fixtures' => ['PlayerQuest2026!'];
        yield '12 caractères pile' => ['Abcdefghijk!'];
        yield 'majuscule accentuée' => ['éléphant-ÉTÉ'];
        yield 'caractère spécial non ASCII' => ['Motdepassé€xx'];
    }

    #[DataProvider('validPasswords')]
    public function testValidPasswordIsAccepted(string $password): void
    {
        $this->validator->validate($password, new StrongPassword());

        $this->assertNoViolation();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPasswords(): iterable
    {
        yield 'trop court' => ['Abcdefghij!'];
        yield 'sans majuscule' => ['playerquest2026!'];
        yield 'sans caractère spécial' => ['PlayerQuest2026'];
        // un espace ne compte pas comme caractère spécial
        yield 'seulement un espace' => ['Player Quest2026'];
    }

    #[DataProvider('invalidPasswords')]
    public function testInvalidPasswordIsRefused(string $password): void
    {
        $constraint = new StrongPassword();
        $this->validator->validate($password, $constraint);

        $this->buildViolation($constraint->message)->assertRaised();
    }

    public function testEmptyValueIsLeftToOtherConstraints(): void
    {
        $this->validator->validate('', new StrongPassword());
        $this->validator->validate(null, new StrongPassword());

        $this->assertNoViolation();
    }
}
