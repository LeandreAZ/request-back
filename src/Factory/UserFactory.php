<?php

namespace App\Factory;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function Symfony\Component\String\u;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    /** Mot de passe en clair des comptes générés (pratique pour se connecter en démo). */
    public const DEFAULT_PASSWORD = 'PlayerQuest2026!';

    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return User::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        $firstName = mb_substr(self::faker()->firstName(), 0, 50);
        $lastName = mb_substr(self::faker()->lastName(), 0, 50);

        // contributor@example.test : réaliste et unique grâce au suffixe numérique
        $email = sprintf(
            '%contributor@example.test',
            u($firstName)->ascii()->lower()->replaceMatches('/[^a-z]/', ''),
            u($lastName)->ascii()->lower()->replaceMatches('/[^a-z]/', ''),
            self::faker()->unique()->numberBetween(1, 99999)
        );

        return [
            'firstName' => $firstName,
            'lastName' => mb_strtoupper($lastName),
            'email' => $email,
            'password' => self::DEFAULT_PASSWORD,
            'roles' => ['ROLE_USER'],
            'image' => null,
            'createdAt' => \DateTimeImmutable::createFromMutable(
                self::faker()->dateTimeBetween('-1 year', 'now')
            ),
        ];
    }

    /** Concepteur : peut créer et modifier les chasses de ses équipes. */
    public function designer(): static
    {
        return $this->with(['roles' => ['ROLE_USER', 'ROLE_DESIGNER']]);
    }

    /** Administrateur : concepteur + gestion des utilisateurs et des équipes. */
    public function admin(): static
    {
        return $this->with(['roles' => ['ROLE_USER', 'ROLE_DESIGNER', 'ROLE_ADMIN']]);
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function (User $user): void {
                static $hashCache = [];
                static $hasher = null;

                if (null === $hasher) {
                    $hasher = new NativePasswordHasher();
                }

                $plain = (string) $user->getPassword();

                if (!isset($hashCache[$plain])) {
                    $hashCache[$plain] = $hasher->hash($plain);
                }

                $user->setPassword($hashCache[$plain]);
            })
        ;
    }
}
