<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Domain\Contracts\RbacAccessReader;
use Illuminate\Support\Facades\DB;

/** Read-only, allowlisted access summary; not an authorization grant. */
final class EditorDashboardReader
{
    public function __construct(private readonly RbacAccessReader $access) {}

    /** @return array{draftAccess: array{scholarship:bool,article:bool,event:bool}} */
    public function forEditor(int $id): array
    {
        abort_unless($this->access->hasRole($id, 'editor')
            && DB::table('users')->where('id', $id)->whereNotNull('email_verified_at')->exists(), 403);
        $permissions = $this->access->permissionsFor($id);
        // Match the existing editor dashboard route gate, without changing RBAC semantics.
        abort_unless(in_array('content.article.draft', $permissions, true), 403);

        return ['draftAccess' => [
            'scholarship' => in_array('content.scholarship.draft', $permissions, true),
            'article' => in_array('content.article.draft', $permissions, true),
            'event' => in_array('content.event.draft', $permissions, true),
        ]];
    }
}
