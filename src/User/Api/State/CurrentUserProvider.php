<?php

declare(strict_types=1);

namespace App\User\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\User\Api\Resource\CurrentUser;
use App\User\Entity\User;
use App\User\Service\EffectivePermissions;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Construit le profil de l'utilisateur authentifié par le jeton JWT.
 *
 * @implements ProviderInterface<CurrentUser>
 */
final readonly class CurrentUserProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private EffectivePermissions $effectivePermissions,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CurrentUser
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            // Impossible si l'opération est bien configurée : sa règle security exige un utilisateur
            // connecté (401 sinon) et le seul fournisseur d'utilisateurs renvoie des User.
            throw new \LogicException(\sprintf('GET /api/me exige un utilisateur %s authentifié : vérifier la règle security de l\'opération et le fournisseur d\'utilisateurs.', User::class));
        }

        $roles = $user->getRoles();

        return new CurrentUser(
            $user->getId(),
            $user->getEmail(),
            $roles,
            $this->effectivePermissions->of($roles),
        );
    }
}
