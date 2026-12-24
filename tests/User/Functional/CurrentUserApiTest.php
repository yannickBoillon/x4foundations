<?php

declare(strict_types=1);

namespace App\Tests\User\Functional;

use App\Tests\Api\ApiTestCase;
use App\Tests\User\Factory\UserFactory;
use App\User\Entity\Role;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

/**
 * Profil de l'utilisateur connecté : GET /api/me (FLEET-003).
 */
final class CurrentUserApiTest extends ApiTestCase
{
    public function testSimpleUserGetsProfileWithReadPermission(): void
    {
        $user = UserFactory::createOne(['email' => 'pilote@example.com']);

        $response = self::clientFor($user)->request('GET', '/api/me', ['headers' => ['Accept' => 'application/json']]);

        self::assertResponseIsSuccessful();
        self::assertSame([
            'id' => (string) $user->getId(),
            'email' => 'pilote@example.com',
            'roles' => ['ROLE_USER'],
            'permissions' => ['ROLE_PERMISSION_RACE_READ'],
        ], $response->toArray());
    }

    public function testJsonLdProfile(): void
    {
        $user = UserFactory::createOne(['email' => 'pilote@example.com']);

        $response = self::clientFor($user)->request('GET', '/api/me');

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            '@id' => '/api/me',
            '@type' => 'CurrentUser',
            'id' => (string) $user->getId(),
            'email' => 'pilote@example.com',
            'roles' => ['ROLE_USER'],
            'permissions' => ['ROLE_PERMISSION_RACE_READ'],
        ]);
    }

    public function testAdminGetsInheritedPermissionsOnly(): void
    {
        $response = self::clientWithRoles(Role::Admin)->request('GET', '/api/me', ['headers' => ['Accept' => 'application/json']]);

        self::assertResponseIsSuccessful();
        $data = $response->toArray();
        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $data['roles']);
        self::assertIsArray($data['permissions']);
        self::assertContains('ROLE_PERMISSION_RACE_READ', $data['permissions']);
        self::assertContains('ROLE_PERMISSION_RACE_WRITE', $data['permissions']);
        foreach (['ROLE_USER', 'ROLE_PILOT', 'ROLE_FLEET_COMMANDER', 'ROLE_ADMIN'] as $role) {
            self::assertNotContains($role, $data['permissions']);
        }
    }

    public function testPermissionsFollowRoleHierarchyConfiguration(): void
    {
        // Attendu calculé à partir de la configuration réelle (role_hierarchy), pas d'une liste en dur.
        $hierarchy = self::getContainer()->get(RoleHierarchyInterface::class);
        $expected = array_values(array_unique(array_filter(
            $hierarchy->getReachableRoleNames(['ROLE_USER', 'ROLE_ADMIN']),
            static fn (string $role): bool => str_starts_with($role, 'ROLE_PERMISSION_'),
        )));
        sort($expected);

        $response = self::clientWithRoles(Role::Admin)->request('GET', '/api/me', ['headers' => ['Accept' => 'application/json']]);

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $response->toArray()['permissions']);
    }

    public function testProfileExposesNoSensitiveData(): void
    {
        $response = self::clientWithRoles(Role::Pilot)->request('GET', '/api/me', ['headers' => ['Accept' => 'application/json']]);

        self::assertResponseIsSuccessful();
        self::assertSame(['id', 'email', 'roles', 'permissions'], array_keys($response->toArray()));
        $content = strtolower($response->getContent());
        self::assertStringNotContainsString('password', $content);
        self::assertStringNotContainsString('$2y$', $content);
        self::assertStringNotContainsString('$argon2', $content);
    }

    public function testAnonymousIsRejected(): void
    {
        self::anonymousClient()->request('GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testTamperedTokenIsRejected(): void
    {
        $user = UserFactory::createOne();
        $token = self::getContainer()->get(JWTEncoderInterface::class)->encode(['username' => $user->getUserIdentifier()]);

        // Signature modifiée
        self::createClient()->request('GET', '/api/me', ['auth_bearer' => substr($token, 0, -4).'AAAA']);
        self::assertResponseStatusCodeSame(401);

        // Jeton qui n'en est pas un
        self::createClient()->request('GET', '/api/me', ['auth_bearer' => 'not-a-jwt']);
        self::assertResponseStatusCodeSame(401);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $user = UserFactory::createOne();
        $token = self::getContainer()->get(JWTEncoderInterface::class)->encode([
            'username' => $user->getUserIdentifier(),
            'iat' => time() - 7200,
            'exp' => time() - 3600,
        ]);

        self::createClient()->request('GET', '/api/me', ['auth_bearer' => $token]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testOnlyGetIsAllowed(): void
    {
        self::clientWithRoles()->request('PATCH', '/api/me', [
            'json' => ['email' => 'other@example.com'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseStatusCodeSame(405);
    }
}
