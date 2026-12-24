<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Functional;

use App\Tests\Api\ApiTestCase;
use App\Tests\Catalog\Factory\RaceFactory;
use App\User\Entity\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Uid\Uuid;

/**
 * Recette FLEET-001 : cas limites de /api/races au-delà du tableau de la story.
 *
 * Les tests du groupe "known-bug" décrivent le comportement attendu et échouent tant que le bug
 * n'est pas corrigé (voir docs/qa/FLEET-001.md). Ils sont exclus de la suite par défaut
 * (phpunit.dist.xml) : bin/phpunit --group known-bug pour les lancer.
 */
final class RaceApiEdgeCasesTest extends ApiTestCase
{
    // --- Authentification et permissions ---

    public function testAnonymousCannotReadItem(): void
    {
        $race = RaceFactory::createOne();

        self::anonymousClient()->request('GET', '/api/races/'.$race->getId());

        self::assertResponseStatusCodeSame(401);
    }

    public function testAnonymousCannotWrite(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        $client = self::anonymousClient();

        $client->request('POST', '/api/races', ['json' => ['code' => 'teladi', 'name' => 'Teladi']]);
        self::assertResponseStatusCodeSame(401);

        $client->request('PATCH', '/api/races/'.$race->getId(), [
            'json' => ['name' => 'x'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);
        self::assertResponseStatusCodeSame(401);

        $client->request('DELETE', '/api/races/'.$race->getId());
        self::assertResponseStatusCodeSame(401);

        RaceFactory::assert()->count(1);
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argon']);
    }

    public function testInvalidTokenIsRejected(): void
    {
        self::anonymousClient()->request('GET', '/api/races', ['auth_bearer' => 'not-a-jwt']);

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Les rôles intermédiaires (pilote, commandant de flotte) n'ont pas la permission d'écriture.
     */
    #[DataProvider('nonAdminRoles')]
    public function testNonAdminRolesCannotCreate(Role $role): void
    {
        self::clientWithRoles($role)->request('POST', '/api/races', ['json' => ['code' => 'argon', 'name' => 'Argon']]);

        self::assertResponseStatusCodeSame(403);
        RaceFactory::assert()->empty();
    }

    /**
     * @return iterable<string, array{Role}>
     */
    public static function nonAdminRoles(): iterable
    {
        yield 'pilote' => [Role::Pilot];
        yield 'commandant de flotte' => [Role::FleetCommander];
    }

    // --- Champs en lecture seule ---

    public function testPatchIgnoresCode(): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);

        $response = self::clientWithRoles(Role::Admin)->request('PATCH', '/api/races/'.$race->getId(), [
            'json' => ['code' => 'teladi', 'name' => 'Argoniens'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('argon', $response->toArray()['code']);
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argoniens']);
    }

    public function testPostIgnoresClientProvidedIdInJsonLd(): void
    {
        $forcedId = (string) Uuid::v7();

        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', [
            'json' => ['id' => $forcedId, 'code' => 'argon', 'name' => 'Argon'],
            'headers' => ['Content-Type' => 'application/ld+json'],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertNotSame($forcedId, $response->toArray()['id']);
    }

    /**
     * BUG-4 : en application/json, un champ `id` dans le corps d'un POST est pris pour un
     * identifiant d'objet existant : 500 « Update is not allowed for this operation. ».
     * Attendu : id ignoré (201, comme en JSON-LD) ou erreur client, jamais 500.
     */
    #[Group('known-bug')]
    public function testPostWithIdInPlainJsonIsNotAServerError(): void
    {
        $forcedId = (string) Uuid::v7();

        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', [
            'json' => ['id' => $forcedId, 'code' => 'argon', 'name' => 'Argon'],
            'headers' => ['Content-Type' => 'application/json'],
        ]);

        self::assertLessThan(500, $response->getStatusCode());
        if (201 === $response->getStatusCode()) {
            self::assertNotSame($forcedId, $response->toArray()['id']);
        }
    }

    // --- Valeurs limites ---

    public function testPatchUnknownRaceReturns404(): void
    {
        self::clientWithRoles(Role::Admin)->request('PATCH', '/api/races/'.Uuid::v7(), [
            'json' => ['name' => 'x'],
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testGetWithMalformedIdReturns404(): void
    {
        self::clientWithRoles()->request('GET', '/api/races/not-a-uuid');

        self::assertResponseStatusCodeSame(404);
    }

    public function testNameOf120CharactersIsAccepted(): void
    {
        $name = str_repeat('é', 120);

        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', ['json' => ['code' => 'argon', 'name' => $name]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame($name, $response->toArray()['name']);
    }

    public function testCodeOf64CharactersIsAccepted(): void
    {
        self::clientWithRoles(Role::Admin)->request('POST', '/api/races', ['json' => ['code' => str_repeat('a', 64), 'name' => 'Argon']]);

        self::assertResponseStatusCodeSame(201);
    }

    /**
     * @param array<string, string> $payload
     */
    #[DataProvider('invalidPayloads')]
    public function testInvalidPayloadReturns422(string $method, array $payload, string $invalidProperty): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        $client = self::clientWithRoles(Role::Admin);

        $response = 'POST' === $method
            ? $client->request('POST', '/api/races', ['json' => $payload])
            : $client->request('PATCH', '/api/races/'.$race->getId(), [
                'json' => $payload,
                'headers' => ['Content-Type' => 'application/merge-patch+json'],
            ]);

        self::assertResponseStatusCodeSame(422);
        $violations = $response->toArray(false)['violations'];
        self::assertIsArray($violations);
        self::assertContains($invalidProperty, array_column($violations, 'propertyPath'));
        RaceFactory::assert()->count(1);
        RaceFactory::assert()->exists(['code' => 'argon', 'name' => 'Argon']);
    }

    /**
     * @return iterable<string, array{string, array<string, string>, string}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'POST sans code' => ['POST', ['name' => 'Teladi'], 'code'];
        yield 'POST sans nom' => ['POST', ['code' => 'teladi'], 'name'];
        yield 'POST code en majuscules' => ['POST', ['code' => 'TELADI', 'name' => 'Teladi'], 'code'];
        yield 'POST code avec tiret' => ['POST', ['code' => 'teladi-co', 'name' => 'Teladi'], 'code'];
        yield 'POST code de 65 caractères' => ['POST', ['code' => str_repeat('a', 65), 'name' => 'Teladi'], 'code'];
        yield 'POST code avec caractères spéciaux' => ['POST', ['code' => "teladi';--", 'name' => 'Teladi'], 'code'];
        yield 'PATCH nom vide' => ['PATCH', ['name' => ''], 'name'];
        yield 'PATCH sans nom' => ['PATCH', [], 'name'];
        yield 'PATCH nom de 121 caractères' => ['PATCH', ['name' => str_repeat('a', 121)], 'name'];
    }

    // --- Bugs connus (voir docs/qa/FLEET-001.md) ---

    /**
     * BUG-2 : un nom composé uniquement d'espaces passe la validation du DTO puis est rejeté par
     * l'entité (InvalidArgumentException → 400), sans violation sur `name`.
     */
    #[Group('known-bug')]
    #[DataProvider('blankNamePayloads')]
    public function testWhitespaceOnlyNameReturns422(string $method): void
    {
        $race = RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon']);
        $client = self::clientWithRoles(Role::Admin);

        $response = 'POST' === $method
            ? $client->request('POST', '/api/races', ['json' => ['code' => 'teladi', 'name' => '   ']])
            : $client->request('PATCH', '/api/races/'.$race->getId(), [
                'json' => ['name' => '   '],
                'headers' => ['Content-Type' => 'application/merge-patch+json'],
            ]);

        self::assertResponseStatusCodeSame(422);
        $violations = $response->toArray(false)['violations'];
        self::assertIsArray($violations);
        self::assertContains('name', array_column($violations, 'propertyPath'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankNamePayloads(): iterable
    {
        yield 'POST' => ['POST'];
        yield 'PATCH' => ['PATCH'];
    }

    /**
     * BUG-3 : un corps JSON mal formé ou mal typé renvoie 500 au lieu d'une erreur client.
     */
    #[Group('known-bug')]
    #[DataProvider('malformedBodies')]
    public function testMalformedBodyReturnsClientError(string $body): void
    {
        $response = self::clientWithRoles(Role::Admin)->request('POST', '/api/races', [
            'body' => $body,
            'headers' => ['Content-Type' => 'application/ld+json'],
        ]);

        self::assertContains($response->getStatusCode(), [400, 422]);
        RaceFactory::assert()->empty();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'JSON invalide' => ['{"code":'];
        yield 'nom de type entier' => ['{"code":"argon","name":42}'];
    }
}
