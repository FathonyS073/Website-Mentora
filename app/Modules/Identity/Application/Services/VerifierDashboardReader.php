<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Domain\Contracts\RbacAccessReader;
use Illuminate\Support\Facades\DB;

/** Read-only permission summary for the Verifier workspace. Not an authorization grant. */
final class VerifierDashboardReader
{
    public function __construct(private readonly RbacAccessReader $access) {}

    /** @return array{access: array{review:bool,viewProfile:bool,updateProfile:bool}} */
    public function forVerifier(int $id): array
    {
        abort_unless($this->access->hasRole($id, 'verifier')
            && DB::table('users')->where('id', $id)->whereNotNull('email_verified_at')->exists(), 403);

        $permissions = $this->access->permissionsFor($id);
        // Preserve the existing route gate and explicit role requirement.
        abort_unless(in_array('content.review', $permissions, true), 403);

        return ['access' => [
            'review' => in_array('content.review', $permissions, true),
            'viewProfile' => in_array('profile.view', $permissions, true),
            'updateProfile' => in_array('profile.update', $permissions, true),
        ]];
    }
}
