<?php

declare(strict_types=1);

namespace App\Tests\User\Functional;

use App\Tests\Api\ApiTestCase;
use App\Tests\User\Factory\UserFactory;
use App\User\Entity\Role;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Uid\Uuid;

/**
 * Recette de GET /api/me (FLEET-003) : cas limites au-delà des critères écrits
 * (hiérarchie lue depuis la configuration, état en base à chaque appel, jetons forgés,
 * méthodes HTTP, messages d'erreur du contrat).
 */
final class CurrentUserApiEdgeCasesTest extends ApiTestCase
{
    private const array JSON = ['headers' => ['Accept' => 'application/json']];

    // --- Permissions calculées depuis role_hierarchy ---

    /**
     * Attendu calculé par le test lui-même (fermeture transitive du paramètre brut
     * security.role_hierarchy.roles), indépendamment du service RoleHierarchy utilisé par le code.
     */
    #[DataProvider('everyRole')]
    public function testPermissionsMatchRawRoleHierarchyConfigurationForEveryRole(Role $role): void
    {
        $config = self::getContainer()->getParameter('security.role_hierarchy.roles');

        $reachable = [];
        $queue = [Role::User->value, $role->value];
        while ([] !== $queue) {
            $current = array_shift($queue);
            if (isset($reachable[$current])) {
                continue;
            }
            $reachable[$current] = true;
            $children = $config[$current] ?? [];
            foreach ($children as $child) {
                $queue[] = $child;
            }
        }
        $expected = array_values(array_filter(array_keys($reachable), static fn (string $r): bool => str_starts_with($r, 'ROLE_PERMISSION_')));
        sort($expected);

        $roles = Role::User === $role ? [] : [$role];
        $response = self::clientWithRoles(...$roles)->request('GET', '/api/me', self::JSON);

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $response->toArray()['permissions']);
    }

    /**
     * @return iterable<string, array{Role}>
     */
    public static function everyRole(): iterable
    {
        foreach (Role::cases() as $role) {
            yield $role->value => [$role];
        }
    }

    /**
     * Scénario « la liste suit la configuration », de bout en bout : on remplace la hiérarchie
     * de rôles du conteneur par une hiérarchie qui ajoute une permission à ROLE_USER.
     */
    public function testNewPermissionAddedToRoleUserAppearsInProfile(): void
    {
        $user = UserFactory::createOne();
        $client = self::clientFor($user);
        $client->disableReboot();

        // Le set() ne marche que parce qu'EffectivePermissions n'est pas encore instancié à ce
        // moment-là : il recevra la hiérarchie remplacée à sa création, pendant la requête. Si un
        // appel plus haut dans ce test (ou un service démarré au boot) l'instanciait avant, il
        // garderait l'ancienne hiérarchie et ce test échouerait sans que le code soit en cause.
        $config = self::getContainer()->getParameter('security.role_hierarchy.roles');
        $config['ROLE_USER'][] = 'ROLE_PERMISSION_QA_NEW';
        self::getContainer()->set('security.role_hierarchy', new RoleHierarchy(array_map(array_values(...), $config)));

        $response = $client->request('GET', '/api/me', self::JSON);

        self::assertResponseIsSuccessful();
        self::assertSame(['ROLE_PERMISSION_QA_NEW', 'ROLE_PERMISSION_RACE_READ'], $response->toArray()['permissions']);
    }

    public function testPilotAndFleetCommanderGetNoInheritedRoleInPermissions(): void
    {
        foreach ([Role::Pilot, Role::FleetCommander] as $role) {
            $data = self::clientWithRoles($role)->request('GET', '/api/me', self::JSON)->toArray();

            self::assertSame(['ROLE_USER', $role->value], $data['roles']);
            self::assertSame(['ROLE_PERMISSION_RACE_READ'], $data['permissions']);
        }
    }

    // --- Rôles attribués : ordre, doublons ---

    public function testRolesKeepAssignmentOrderWithRoleUserFirstAndPermissionsAreUnique(): void
    {
        $user = UserFactory::new()->withRoles(Role::Admin, Role::Pilot, Role::FleetCommander, Role::Admin)->create();

        $data = self::clientFor($user)->request('GET', '/api/me', self::JSON)->toArray();

        self::assertSame(['ROLE_USER', 'ROLE_ADMIN', 'ROLE_PILOT', 'ROLE_FLEET_COMMANDER'], $data['roles']);
        self::assertSame(['ROLE_PERMISSION_RACE_READ', 'ROLE_PERMISSION_RACE_WRITE'], $data['permissions']);
    }

    // --- Identité ---

    public function testIdIsTheSameAsInUsersResourceAndEmailIsLowercase(): void
    {
        $user = UserFactory::createOne(['email' => 'Pilote.MAJ@Example.COM']);
        $client = self::clientFor($user);

        $me = $client->request('GET', '/api/me', self::JSON)->toArray();
        self::assertSame('pilote.maj@example.com', $me['email']);
        self::assertIsString($me['id']);
        self::assertTrue(Uuid::isValid($me['id']));

        $client->request('GET', '/api/users/'.$me['id'], self::JSON);
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['id' => $me['id'], 'email' => $me['email']]);
    }

    public function testQueryStringOrBodyCannotSelectAnotherUser(): void
    {
        $other = UserFactory::new()->withRoles(Role::Admin)->create(['email' => 'admin@example.com']);
        $me = UserFactory::createOne(['email' => 'pilote@example.com']);

        $response = self::clientFor($me)->request('GET', '/api/me?id='.$other->getId().'&email=admin@example.com', [
            'headers' => ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            'body' => '{"id":"'.$other->getId().'","email":"admin@example.com"}',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('pilote@example.com', $response->toArray()['email']);
        self::assertSame(['ROLE_PERMISSION_RACE_READ'], $response->toArray()['permissions']);
    }

    // --- État en base à chaque appel (même jeton) ---

    public function testRoleAssignedOrRevokedAfterTokenIssuanceIsVisibleWithSameToken(): void
    {
        $user = UserFactory::createOne();
        $id = $user->getId();
        $client = self::clientFor($user);

        self::assertSame(['ROLE_PERMISSION_RACE_READ'], $client->request('GET', '/api/me', self::JSON)->toArray()['permissions']);

        $this->changeRoles($id, static fn (User $u) => $u->assignRole(Role::Admin));
        $data = $client->request('GET', '/api/me', self::JSON)->toArray();
        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $data['roles']);
        self::assertSame(['ROLE_PERMISSION_RACE_READ', 'ROLE_PERMISSION_RACE_WRITE'], $data['permissions']);

        $this->changeRoles($id, static fn (User $u) => $u->revokeRole(Role::Admin));
        $data = $client->request('GET', '/api/me', self::JSON)->toArray();
        self::assertSame(['ROLE_USER'], $data['roles']);
        self::assertSame(['ROLE_PERMISSION_RACE_READ'], $data['permissions']);
    }

    public function testTokenOfDeletedUserIsRejected(): void
    {
        $user = UserFactory::createOne();
        $id = $user->getId();
        $client = self::clientFor($user);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $entity = $em->find(User::class, $id);
        self::assertNotNull($entity);
        $em->remove($entity);
        $em->flush();

        $client->request('GET', '/api/me', self::JSON);

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Un jeton correctement signé qui revendique ROLE_ADMIN dans ses claims ne donne pas les
     * permissions d'admin : les rôles viennent de la base.
     */
    public function testRolesClaimInTokenIsIgnored(): void
    {
        $user = UserFactory::createOne();
        $token = self::getContainer()->get(JWTEncoderInterface::class)->encode([
            'username' => $user->getUserIdentifier(),
            'roles' => ['ROLE_USER', 'ROLE_ADMIN'],
        ]);

        $response = self::createClient()->request('GET', '/api/me', ['auth_bearer' => $token] + self::JSON);

        self::assertResponseIsSuccessful();
        self::assertSame(['ROLE_USER'], $response->toArray()['roles']);
        self::assertSame(['ROLE_PERMISSION_RACE_READ'], $response->toArray()['permissions']);
    }

    // --- Erreurs du contrat ---

    public function testErrorMessagesMatchContract(): void
    {
        $user = UserFactory::createOne();
        $encoder = self::getContainer()->get(JWTEncoderInterface::class);
        $expired = $encoder->encode(['username' => $user->getUserIdentifier(), 'iat' => time() - 7200, 'exp' => time() - 3600]);

        $cases = [
            'JWT Token not found' => [],
            'Invalid JWT Token' => ['auth_bearer' => 'not-a-jwt'],
            'Expired JWT Token' => ['auth_bearer' => $expired],
        ];
        foreach ($cases as $message => $options) {
            self::createClient()->request('GET', '/api/me', $options + self::JSON);
            self::assertResponseStatusCodeSame(401);
            self::assertJsonEquals(['code' => 401, 'message' => $message]);
        }
    }

    public function testUnsignedTokenWithAlgNoneIsRejected(): void
    {
        $user = UserFactory::new()->withRoles(Role::Admin)->create();
        $b64 = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $token = $b64('{"alg":"none","typ":"JWT"}').'.'.$b64((string) json_encode([
            'username' => $user->getUserIdentifier(),
            'iat' => time(),
            'exp' => time() + 3600,
        ])).'.';

        self::createClient()->request('GET', '/api/me', ['auth_bearer' => $token]);

        self::assertResponseStatusCodeSame(401);
    }

    #[DataProvider('forbiddenMethods')]
    public function testOtherMethodsAreNotAllowed(string $method): void
    {
        $user = UserFactory::createOne(['email' => 'pilote@example.com']);
        $client = self::clientFor($user);

        $client->request($method, '/api/me', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => '{"email":"hacker@example.com","roles":["ROLE_ADMIN"]}',
        ]);
        self::assertResponseStatusCodeSame(405);

        // Rien n'a changé
        $data = $client->request('GET', '/api/me', self::JSON)->toArray();
        self::assertSame('pilote@example.com', $data['email']);
        self::assertSame(['ROLE_USER'], $data['roles']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function forbiddenMethods(): iterable
    {
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            yield $method => [$method];
        }
    }

    /**
     * @param callable(User): void $change
     */
    private function changeRoles(Uuid $id, callable $change): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $user = $em->find(User::class, $id);
        self::assertNotNull($user);
        $change($user);
        $em->flush();
        $em->clear();
    }
}
