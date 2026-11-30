<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Infrastructure\Models\GuardianMemberLink as Link;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/** Read-only, consent-scoped dashboard projection. Never returns Member email or free-text goals. */
final class GuardianDashboardReader
{
    public function __construct(private readonly GuardianLinkManager $manager) {}

    public function forGuardian(int $guardian): array
    {
        abort_unless($this->manager->eligible($guardian, 'guardian'), 403);
        $base = DB::table('guardian_member_links as l')
            ->join('users as m', 'm.id', '=', 'l.member_id')
            ->join('users as g', 'g.id', '=', 'l.guardian_id')
            ->where('l.guardian_id', $guardian)
            ->whereNotNull('m.email_verified_at')->whereNotNull('g.email_verified_at')
            ->whereIn('l.status', [Link::PENDING, Link::APPROVED]);
        $this->requireRoleAndPermission($base, 'l.member_id', 'member', 'profile.view');
        $this->requireRoleAndPermission($base, 'l.guardian_id', 'guardian', 'guardian.links.view');

        $counts = (clone $base)->select('l.status')->selectRaw('COUNT(*) AS total')
            ->groupBy('l.status')->pluck('total', 'status');

        // The profile join is conditional on the specific relationship's consent.
        // Both account/permission predicates and approved status remain in the same query.
        $rows = (clone $base)->where('l.status', Link::APPROVED)
            ->leftJoin('member_education_profiles as p', function (JoinClause $join): void {
                $join->on('p.user_id', '=', 'l.member_id')->where('l.can_view_profile', true);
            })
            ->select(['l.id', 'm.name', 'l.can_view_profile', 'l.can_view_progress',
                'p.id as profile_id', 'p.education_level', 'p.study_program', 'p.institution_name',
                'p.target_education_level', 'p.interest_area'])
            ->orderByDesc('l.approved_at')->orderByDesc('l.id')->limit(10)->get();

        $members = $rows->map(static fn ($row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'can_view_profile' => (bool) $row->can_view_profile,
            'can_view_progress' => (bool) $row->can_view_progress,
            'profile' => $row->can_view_profile && $row->profile_id !== null ? [
                'education_level' => $row->education_level,
                'study_program' => $row->study_program,
                'institution_name' => $row->institution_name,
                'target_education_level' => $row->target_education_level,
                'interest_area' => $row->interest_area,
            ] : null,
        ])->all();

        return [
            'connected_count' => (int) ($counts[Link::APPROVED] ?? 0),
            'pending_count' => (int) ($counts[Link::PENDING] ?? 0),
            'members' => $members,
            'can_request' => $this->manager->eligible($guardian, 'guardian', true),
        ];
    }

    private function requireRoleAndPermission(Builder $query, string $owner, string $role, string $permission): void
    {
        $query->whereExists(static function (Builder $sub) use ($owner, $role): void {
            $sub->selectRaw('1')->from('user_roles as r')->whereColumn('r.user_id', $owner)->where('r.role_code', $role);
        })->whereExists(static function (Builder $sub) use ($owner, $permission): void {
            $sub->selectRaw('1')->from('user_roles as ur')
                ->join('role_permissions as rp', 'rp.role_code', '=', 'ur.role_code')
                ->whereColumn('ur.user_id', $owner)->where('rp.permission_code', $permission);
        });
    }
}
