<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase as BaseApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\User\Factory\UserFactory;
use App\User\Entity\Role;
use App\User\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Base des tests fonctionnels de l'API : base de test remise à zéro avant chaque test
 * (ResetDatabase) et clients HTTP authentifiés par un vrai jeton JWT.
 */
abstract class ApiTestCase extends BaseApiTestCase
{
    use Factories;
    use ResetDatabase;

    protected static ?bool $alwaysBootKernel = false;

    /**
     * Client anonyme (aucun en-tête Authorization).
     */
    protected static function anonymousClient(): Client
    {
        return static::createClient();
    }

    /**
     * Client authentifié en tant que nouvel utilisateur portant ces rôles (ROLE_USER toujours inclus).
     */
    protected static function clientWithRoles(Role ...$roles): Client
    {
        return static::clientFor(UserFactory::new()->withRoles(...$roles)->create());
    }

    /**
     * Client authentifié en tant que cet utilisateur.
     */
    protected static function clientFor(User $user): Client
    {
        $client = static::createClient();
        $token = static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);
        $client->setDefaultOptions(['auth_bearer' => $token]);

        return $client;
    }
}
