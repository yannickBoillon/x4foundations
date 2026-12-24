<?php

declare(strict_types=1);

namespace App\Tests\User\Unit;

use App\User\Service\EffectivePermissions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Role\RoleHierarchy;

final class EffectivePermissionsTest extends TestCase
{
    private const array HIERARCHY = [
        'ROLE_USER' => ['ROLE_PERMISSION_RACE_READ'],
        'ROLE_PILOT' => ['ROLE_USER'],
        'ROLE_FLEET_COMMANDER' => ['ROLE_PILOT'],
        'ROLE_ADMIN' => ['ROLE_FLEET_COMMANDER', 'ROLE_PERMISSION_RACE_WRITE'],
    ];

    public function testUserGetsOwnPermissions(): void
    {
        self::assertSame(['ROLE_PERMISSION_RACE_READ'], $this->permissions(self::HIERARCHY, ['ROLE_USER']));
    }

    public function testPermissionsAreInheritedThroughWholeHierarchyWithoutRoles(): void
    {
        self::assertSame(
            ['ROLE_PERMISSION_RACE_READ', 'ROLE_PERMISSION_RACE_WRITE'],
            $this->permissions(self::HIERARCHY, ['ROLE_USER', 'ROLE_ADMIN']),
        );
    }

    public function testPermissionsAreSortedAndUnique(): void
    {
        $hierarchy = [
            'ROLE_USER' => ['ROLE_PERMISSION_ZETA', 'ROLE_PERMISSION_ALPHA'],
            'ROLE_MANAGER' => ['ROLE_USER', 'ROLE_PERMISSION_ALPHA', 'ROLE_PERMISSION_MID'],
        ];

        self::assertSame(
            ['ROLE_PERMISSION_ALPHA', 'ROLE_PERMISSION_MID', 'ROLE_PERMISSION_ZETA'],
            $this->permissions($hierarchy, ['ROLE_USER', 'ROLE_MANAGER', 'ROLE_MANAGER']),
        );
    }

    public function testNewPermissionInConfigurationAppearsWithoutCodeChange(): void
    {
        $hierarchy = self::HIERARCHY;
        $hierarchy['ROLE_USER'][] = 'ROLE_PERMISSION_FACTION_READ';

        self::assertSame(
            ['ROLE_PERMISSION_FACTION_READ', 'ROLE_PERMISSION_RACE_READ'],
            $this->permissions($hierarchy, ['ROLE_USER']),
        );
    }

    public function testDirectlyAssignedPermissionIsKept(): void
    {
        self::assertSame(['ROLE_PERMISSION_DIRECT'], $this->permissions([], ['ROLE_PERMISSION_DIRECT']));
    }

    public function testRoleWithoutPermissionGivesEmptyList(): void
    {
        self::assertSame([], $this->permissions([], ['ROLE_USER']));
    }

    /**
     * @param array<string, list<string>> $hierarchy
     * @param list<string>                $roles
     *
     * @return list<string>
     */
    private function permissions(array $hierarchy, array $roles): array
    {
        return (new EffectivePermissions(new RoleHierarchy($hierarchy)))->of($roles);
    }
}
