<?php

declare(strict_types=1);

namespace App\User\Service;

use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

/**
 * Permissions effectives (ROLE_PERMISSION_*) obtenues à partir de rôles attribués, en suivant
 * toute la hiérarchie de role_hierarchy (config/packages/security.yaml) : aucune permission
 * n'est codée en dur ici.
 */
final readonly class EffectivePermissions
{
    public const string PREFIX = 'ROLE_PERMISSION_';

    public function __construct(private RoleHierarchyInterface $roleHierarchy)
    {
    }

    /**
     * @param list<string> $roles rôles attribués
     *
     * @return list<string> permissions triées par ordre alphabétique, sans doublon
     */
    public function of(array $roles): array
    {
        $permissions = array_values(array_unique(array_filter(
            $this->roleHierarchy->getReachableRoleNames($roles),
            static fn (string $role): bool => str_starts_with($role, self::PREFIX),
        )));
        sort($permissions, \SORT_STRING);

        return $permissions;
    }
}
