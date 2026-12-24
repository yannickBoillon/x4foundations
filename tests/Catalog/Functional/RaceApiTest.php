<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Functional;

use App\Tests\Api\ApiTestCase;
use App\Tests\Catalog\Factory\RaceFactory;
use App\User\Entity\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

/**
 * Recette de l'API /api/races (FLEET-001).
 */
final class RaceApiTest extends ApiTestCase
{
    // --- Lecture ---

    public function testListRequiresAuthentication(): void
    {
        self::anonymousClient()->request('GET', '/api/races');

        self::assertResponseStatusCodeSame(401);
    }

    public function testListIsSortedByCode(): void
    {
        RaceFactory::createOne(['code' => 'teladi', 'name' => 'Teladi']);
        RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        RaceFactory::createOne(['code' => 'paranid', 'name' => 'Paranid']);

        $response = self::clientWithRoles()->request('GET', '/api/races');

        self::assertResponseIsSuccessful();
        $data = $response->toArray();
        self::assertSame(3, $data['totalItems']);
        self::assertIsArray($data['member']);
        self::assertSame(['argon', 'paranid', 'teladi'], array_column($data['member'], 'code'));
    }

    public function testGetExposesOnlyIdCodeAndName(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        $client = self::clientWithRoles();

        // JSON-LD (format par défaut) : id, code, name + métadonnées JSON-LD (@context, @id, @type)
        $response = $client->request('GET', '/api/races/'.$race->getId());
        self::assertResponseIsSuccessful();
        $data = $response->toArray();
        $fields = array_values(array_filter(array_keys($data), static fn (string $key): bool => !str_starts_with($key, '@')));
        self::assertSame(['id', 'code', 'name'], $fields);
        self::assertSame((string) $race->getId(), $data['id']);
        self::assertSame('argon', $data['code']);
        self::assertSame('Argon', $data['name']);

        // JSON brut : exactement id, code, name
        $response = $client->request('GET', '/api/races/'.$race->getId(), ['headers' => ['Accept' => 'application/json']]);
        self::assertResponseIsSuccessful();
        self::assertSame(['id' => (string) $race->getId(), 'code' => 'argon', 'name' => 'Argon'], $response->toArray());
    }

    public function testGetUnknownRaceReturns404(): void
    {
        self::clientWithRoles()->request('GET', '/api/races/'.Uuid::v7());

        self::assertResponseStatusCodeSame(404);
    }

    // --- Création ---

    public function testUserCannotCreateRace(): void
    {
        self::clientWithRoles()->request('POST', '/api/races', ['json' => ['code' => 'argon', 'name' => 'Argon']]);

        self::assertResponseStatusCodeSame(403);
        RaceFactory::assert()->empty();
    }

    public function testAdminCreatesRace(): void
    {
        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', ['json' => ['code' => 'argon', 'name' => 'Argon']]);

        self::assertResponseStatusCodeSame(201);
        $data = $response->toArray();
        self::assertSame('argon', $data['code']);
        self::assertSame('Argon', $data['name']);
        self::assertIsString($data['id']);
        self::assertTrue(Uuid::isValid($data['id']));
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argon']);
    }

    public function testCreateWithUsedCodeReturns409(): void
    {
        RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);

        self::clientWithRoles(Role::Admin)->request('POST', '/api/races', ['json' => ['code' => 'argon', 'name' => 'Autre Argon']]);

        self::assertResponseStatusCodeSame(409);
        RaceFactory::assert()->count(1);
    }

    /**
     * @param array<string, string> $payload
     */
    #[DataProvider('invalidCreatePayloads')]
    public function testCreateWithInvalidPayloadReturns422(array $payload, string $invalidProperty): void
    {
        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', ['json' => $payload]);

        self::assertResponseStatusCodeSame(422);
        $violations = $response->toArray(false)['violations'];
        self::assertIsArray($violations);
        self::assertContains($invalidProperty, array_column($violations, 'propertyPath'));
        RaceFactory::assert()->empty();
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidCreatePayloads(): iterable
    {
        yield 'code au mauvais format' => [['code' => 'Argon Fed', 'name' => 'x'], 'code'];
        yield 'nom vide' => [['code' => 'argon', 'name' => ''], 'name'];
        yield 'nom de 121 caractères' => [['code' => 'argon', 'name' => str_repeat('a', 121)], 'name'];
    }

    // --- Renommage ---

    public function testAdminRenamesRace(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);

        $response = self::clientWithRoles(Role::Admin)->request('PATCH', '/api/races/'.$race->getId(), [
            'json' => ['name' => 'Argoniens'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseStatusCodeSame(200);
        $data = $response->toArray();
        self::assertSame('Argoniens', $data['name']);
        self::assertSame('argon', $data['code']);
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argoniens']);
    }

    public function testUserCannotRenameRace(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);

        self::clientWithRoles()->request('PATCH', '/api/races/'.$race->getId(), [
            'json' => ['name' => 'x'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseStatusCodeSame(403);
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argon']);
    }

    // --- Suppression ---

    public function testAdminDeletesRace(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        $client = self::clientWithRoles(Role::Admin);

        $client->request('DELETE', '/api/races/'.$race->getId());
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/races/'.$race->getId());
        self::assertResponseStatusCodeSame(404);
        RaceFactory::assert()->empty();
    }

    public function testUserCannotDeleteRace(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);

        self::clientWithRoles()->request('DELETE', '/api/races/'.$race->getId());

        self::assertResponseStatusCodeSame(403);
        RaceFactory::assert()->count(1);
    }

    public function testDeleteUnknownRaceReturns404(): void
    {
        self::clientWithRoles(Role::Admin)->request('DELETE', '/api/races/'.Uuid::v7());

        self::assertResponseStatusCodeSame(404);
    }
}
