<?php

declare(strict_types=1);

namespace App\User\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Factory\OpenApiFactory;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\User\Api\State\CurrentUserProvider;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

/**
 * Profil de l'utilisateur connecté : GET /api/me.
 *
 * Ressource en lecture seule, non persistée, construite par CurrentUserProvider à partir de
 * l'utilisateur du jeton. Le front s'en sert pour connaître les permissions effectives
 * (le jeton JWT ne porte que les rôles attribués).
 */
#[ApiResource(
    shortName: 'CurrentUser',
    operations: [
        // Aucune permission dédiée : tout utilisateur connecté lit son propre profil (FLEET-003).
        new Get(
            uriTemplate: '/me',
            uriVariables: [],
            security: "is_granted('IS_AUTHENTICATED_FULLY')",
            provider: CurrentUserProvider::class,
            // Réponses OpenAPI déclarées à la main : sans cela, API Platform annonce 403 (règle
            // security) et 404 (opération d'item), qui ne peuvent pas arriver, et oublie le 401.
            openapi: new Operation(
                summary: 'Profil de l\'utilisateur connecté',
                description: 'Identifiant, e-mail, rôles attribués et permissions effectives (ROLE_PERMISSION_*) de l\'utilisateur du jeton JWT.',
                responses: [
                    '200' => new Response(
                        description: 'Profil de l\'utilisateur connecté',
                        content: new \ArrayObject([
                            'application/ld+json' => ['schema' => ['$ref' => '#/components/schemas/CurrentUser.jsonld-current_user.read']],
                            'application/json' => ['schema' => ['$ref' => '#/components/schemas/CurrentUser-current_user.read']],
                        ]),
                    ),
                    '401' => new Response(
                        description: 'Jeton JWT absent, invalide ou expiré',
                        content: new \ArrayObject([
                            'application/json' => ['schema' => [
                                'type' => 'object',
                                'properties' => ['code' => ['type' => 'integer', 'example' => 401], 'message' => ['type' => 'string', 'example' => 'JWT Token not found']],
                            ]],
                        ]),
                    ),
                ],
            ),
            extraProperties: [OpenApiFactory::OVERRIDE_OPENAPI_RESPONSES => false],
        ),
    ],
    normalizationContext: ['groups' => ['current_user:read']],
)]
final readonly class CurrentUser
{
    /**
     * @param list<string> $roles       rôles attribués, ROLE_USER compris
     * @param list<string> $permissions permissions effectives (ROLE_PERMISSION_*), triées
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        #[Groups(['current_user:read'])]
        public Uuid $id,
        #[Groups(['current_user:read'])]
        public string $email,
        #[Groups(['current_user:read'])]
        public array $roles,
        #[Groups(['current_user:read'])]
        public array $permissions,
    ) {
    }
}
