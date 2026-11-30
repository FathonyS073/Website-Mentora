<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Infrastructure\Models\GuardianMemberLink as Link;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class GuardianDashboardIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
        $this->withoutVite();
    }

    public function test_empty_dashboard_is_read_only(): void
    {
        $this->actingAs($this->account('guardian'))->get('/guardian/dashboard')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Mentora/Identity/RoleDashboard')
                ->where('guardianDashboard.connected_count', 0)->where('guardianDashboard.pending_count', 0)
                ->has('guardianDashboard.members', 0)->where('guardianDashboard.can_request', true)->etc());
        $this->assertDatabaseCount('guardian_member_links', 0);
        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_approved_profile_is_minimal_and_pending_identity_is_never_returned(): void
    {
        $g = $this->account('guardian'); $m = $this->account('member'); $pending = $this->account('member');
        $this->profile($m); $this->profile($pending);
        $this->link($g, $m, Link::APPROVED, true, false);
        $this->link($g, $pending, Link::PENDING, true, true);
        $response = $this->actingAs($g)->get('/guardian/dashboard');
        $response->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('guardianDashboard.connected_count', 1)->where('guardianDashboard.pending_count', 1)
            ->has('guardianDashboard.members', 1)->where('guardianDashboard.members.0.name', $m->name)
            ->where('guardianDashboard.members.0.profile.education_level', 's1')
            ->where('guardianDashboard.members.0.profile.study_program', 'Teknik Informatika')
            ->missing('guardianDashboard.members.0.email')->missing('guardianDashboard.members.0.member_id')
            ->missing('guardianDashboard.members.0.profile.study_goal')
            ->missing('guardianDashboard.members.0.profile.preferred_location')->etc());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertDontSee($pending->name)->assertDontSee('PRIVATE-GOAL-123');
    }

    public function test_progress_only_consent_never_returns_education_data(): void
    {
        $g = $this->account('guardian'); $m = $this->account('member'); $this->profile($m);
        $this->link($g, $m, Link::APPROVED, false, true);
        $this->actingAs($g)->get('/guardian/dashboard')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('guardianDashboard.members.0.can_view_profile', false)
            ->where('guardianDashboard.members.0.can_view_progress', true)
            ->where('guardianDashboard.members.0.profile', null)->etc())->assertDontSee('Teknik Informatika');
    }

    public function test_other_guardians_links_and_rejected_or_revoked_links_are_excluded(): void
    {
        $g = $this->account('guardian'); $other = $this->account('guardian'); $m = $this->account('member');
        $this->profile($m); $this->link($other, $m, Link::APPROVED, true, true);
        $this->link($g, $this->account('member'), Link::REJECTED, true, true);
        $this->link($g, $this->account('member'), Link::REVOKED, true, true);
        $this->actingAs($g)->get('/guardian/dashboard?guardian_id='.$other->id.'&member_id='.$m->id)
            ->assertOk()->assertInertia(fn (Assert $p) => $p->where('guardianDashboard.connected_count', 0)
                ->where('guardianDashboard.pending_count', 0)->has('guardianDashboard.members', 0)->etc());
    }

    public function test_revocation_and_member_role_loss_remove_dashboard_data_on_next_request(): void
    {
        $g = $this->account('guardian'); $m = $this->account('member'); $this->profile($m);
        $id = $this->link($g, $m, Link::APPROVED, true, true);
        $this->actingAs($g)->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p->where('guardianDashboard.connected_count', 1)->etc());
        DB::table('guardian_member_links')->where('id', $id)->update(['status' => Link::REVOKED]);
        $this->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p->has('guardianDashboard.members', 0)->etc());
        DB::table('guardian_member_links')->where('id', $id)->update(['status' => Link::APPROVED]);
        DB::table('user_roles')->where('user_id', $m->id)->delete();
        $this->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p->where('guardianDashboard.connected_count', 0)->has('guardianDashboard.members', 0)->etc());
    }

    public function test_member_permission_and_verification_are_rechecked(): void
    {
        $g = $this->account('guardian'); $m = $this->account('member'); $this->profile($m);
        $this->link($g, $m, Link::APPROVED, true, true);
        DB::table('users')->where('id', $m->id)->update(['email_verified_at' => null]);
        $this->actingAs($g)->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p->has('guardianDashboard.members', 0)->etc());
        DB::table('users')->where('id', $m->id)->update(['email_verified_at' => now()]);
        DB::table('role_permissions')->where('role_code', 'member')->where('permission_code', 'profile.view')->delete();
        $this->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p->has('guardianDashboard.members', 0)->etc());
    }

    public function test_guardian_permission_loss_denies_and_staff_has_no_guardian_payload(): void
    {
        $g = $this->account('guardian');
        DB::table('role_permissions')->where('role_code', 'guardian')->where('permission_code', 'guardian.links.view')->delete();
        $this->actingAs($g)->get('/guardian/dashboard')->assertForbidden();
        $this->actingAs($this->account('superadmin'))->get('/superadmin/dashboard')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->missing('guardianDashboard')->etc());
    }

    public function test_approved_without_education_profile_is_not_fabricated(): void
    {
        $g = $this->account('guardian'); $m = $this->account('member');
        $this->link($g, $m, Link::APPROVED, true, false);
        $this->actingAs($g)->get('/guardian/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('guardianDashboard.connected_count', 1)->where('guardianDashboard.members.0.profile', null)->etc());
    }

    private function account(string $role): User
    {
        $u = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $u->id, 'role_code' => $role]);
        return $u;
    }
    private function profile(User $u): void
    {
        DB::table('member_education_profiles')->insert(['user_id' => $u->id, 'education_level' => 's1',
            'study_program' => 'Teknik Informatika', 'study_goal' => 'PRIVATE-GOAL-123']);
    }
    private function link(User $g, User $m, string $status, bool $profile, bool $progress): int
    {
        return (int) DB::table('guardian_member_links')->insertGetId(['guardian_id' => $g->id, 'member_id' => $m->id,
            'status' => $status, 'can_view_profile' => $profile, 'can_view_progress' => $progress,
            'approved_at' => $status === Link::APPROVED ? now() : null]);
    }
}
