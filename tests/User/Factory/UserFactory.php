<?php

declare(strict_types=1);

namespace App\Tests\User\Factory;

use App\User\Entity\Role;
use App\User\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Comptes de test, créés par User::register() puis User::assignRole().
 *
 *     UserFactory::createOne();                                  // ROLE_USER
 *     UserFactory::new()->withRoles(Role::Admin)->create();      // ROLE_ADMIN (+ hiérarchie)
 *     UserFactory::createOne(['email' => 'a@fleet.test', 'password' => 'secret']);
 *
 * Le mot de passe en clair (défaut : UserFactory::DEFAULT_PASSWORD) est haché par le hasher de
 * l'application : le compte peut se connecter via POST /api/auth.
 *
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public const string DEFAULT_PASSWORD = 'password';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
        parent::__construct();
    }

    public static function class(): string
    {
        return User::class;
    }

    public function withRoles(Role ...$roles): static
    {
        return $this->with(['roles' => $roles]);
    }

    /**
     * @return array{email: string, password: string, roles: list<Role>}
     */
    protected function defaults(): array
    {
        return [
            'email' => self::faker()->unique()->safeEmail(),
            'password' => self::DEFAULT_PASSWORD,
            'roles' => [],
        ];
    }

    protected function initialize(): static
    {
        return $this->instantiateWith(function (array $attributes): User {
            ['email' => $email, 'password' => $password, 'roles' => $roles] = $attributes;
            \assert(\is_string($email) && \is_string($password) && \is_array($roles));

            $user = User::register($email, 'pending');
            $user->changePassword($this->passwordHasher->hashPassword($user, $password));
            foreach ($roles as $role) {
                \assert($role instanceof Role);
                $user->assignRole($role);
            }

            return $user;
        });
    }
}
