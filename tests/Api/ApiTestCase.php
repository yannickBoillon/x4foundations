<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase as BaseApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\User\Factory\UserFactory;
use App\User\Entity\Role;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

/**
 * Base des tests fonctionnels de l'API : base de test remise à zéro avant chaque test
 * (attribut #[ResetDatabase], appliqué par l'extension PHPUnit de Foundry, qui démarre aussi
 * les fabriques) et clients HTTP authentifiés par un vrai jeton JWT.
 *
 * Un client par test : anonymousClient(), clientWithRoles() et clientFor() renvoient tous le
 * même service "test.api_platform.client" du kernel courant. En créer un second dans le même
 * test remplace le jeton du premier (les deux variables pointent sur le même objet) : pour
 * comparer deux utilisateurs, écrire deux tests.
 *
 * Garde-fou : le kernel refuse de démarrer hors de l'environnement "test" ou sur une base
 * dont le nom ne finit pas par "_test" (avec le suffixe TEST_TOKEN éventuel), avant toute
 * remise à zéro par Foundry.
 */
#[ResetDatabase]
abstract class ApiTestCase extends BaseApiTestCase
{
    protected static ?bool $alwaysBootKernel = false;

    /**
     * @param array<mixed> $options
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        $kernel = parent::createKernel($options);

        if ('test' !== $kernel->getEnvironment()) {
            throw new \LogicException(\sprintf('Les tests fonctionnels doivent tourner dans l\'environnement "test" (reçu : "%s"). Arrêt pour protéger la base de développement.', $kernel->getEnvironment()));
        }

        return $kernel;
    }

    /**
     * @param array<mixed> $options
     */
    protected static function bootKernel(array $options = []): KernelInterface
    {
        $kernel = parent::bootKernel($options);

        /** @var Connection $connection */
        $connection = $kernel->getContainer()->get('doctrine.dbal.default_connection');
        $database = $connection->getParams()['dbname'] ?? null;
        $suffix = '_test'.self::testToken();

        if (!\is_string($database) || !str_ends_with($database, $suffix)) {
            static::ensureKernelShutdown();

            throw new \LogicException(\sprintf('La base des tests doit finir par "%s" (reçu : %s). Arrêt pour protéger la base de développement.', $suffix, var_export($database, true)));
        }

        return $kernel;
    }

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

    private static function testToken(): string
    {
        $token = $_SERVER['TEST_TOKEN'] ?? $_ENV['TEST_TOKEN'] ?? getenv('TEST_TOKEN');

        return \is_string($token) ? $token : '';
    }
}
