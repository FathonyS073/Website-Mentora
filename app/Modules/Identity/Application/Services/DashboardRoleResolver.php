<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Domain\Contracts\RbacAccessReader;

/**
 * Resolves a user's default landing page from server-side RBAC assignments.
 * This only chooses a destination. The destination route MUST enforce RBAC.
 *
 * Multiple-role precedence is intentional: privileged staff context first.
 * An unassigned account keeps the legacy, non-privileged Laravel dashboard
 * until the separate account-provisioning workflow is introduced.
 */
final class DashboardRoleResolver
{
    private const ROLE_TO_ROUTE = [
        'superadmin' => 'superadmin.dashboard',
        'admin' => 'admin.dashboard',
        'verifier' => 'verifier.dashboard',
        'editor' => 'editor.dashboard',
        'guardian' => 'guardian.dashboard',
        'member' => 'member.dashboard',
    ];

    public function __construct(private readonly RbacAccessReader $access)
    {
    }

    public function routeFor(int|string $userId): ?string
    {
        $assigned = $this->access->rolesFor($userId);

        foreach (self::ROLE_TO_ROUTE as $roleCode => $routeName) {
            if (in_array($roleCode, $assigned, true)) {
                return $routeName;
            }
        }

        return null;
    }
}
