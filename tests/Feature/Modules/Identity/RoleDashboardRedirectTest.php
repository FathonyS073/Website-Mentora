<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class RoleDashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_guest_cannot_open_role_landing(): void
    {
        $this->get('/superadmin/dashboard')->assertRedirect(route('login'));
    }

    public function test_unverified_guardian_is_sent_to_email_verification(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assign($user, 'guardian');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_unassigned_user_keeps_only_legacy_placeholder_for_compatibility(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
    }

    public function test_member_redirects_to_existing_member_dashboard(): void
    {
        $this->actingAs($this->userWithRole('member'))
            ->get('/dashboard')
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_guardian_redirects_to_its_dashboard(): void
    {
        $this->actingAs($this->userWithRole('guardian'))
            ->get('/dashboard')
            ->assertRedirect(route('guardian.dashboard'));
    }

    public function test_editor_redirects_to_its_dashboard(): void
    {
        $this->actingAs($this->userWithRole('editor'))
            ->get('/dashboard')
            ->assertRedirect(route('editor.dashboard'));
    }

    public function test_verifier_redirects_to_its_dashboard(): void
    {
        $this->actingAs($this->userWithRole('verifier'))
            ->get('/dashboard')
            ->assertRedirect(route('verifier.dashboard'));
    }

    public function test_admin_redirects_to_its_dashboard(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_superadmin_redirects_to_its_dashboard(): void
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get('/dashboard')
            ->assertRedirect(route('superadmin.dashboard'));
    }

    public function test_each_authorized_role_can_open_own_landing(): void
    {
        foreach (['guardian', 'editor', 'verifier', 'admin', 'superadmin'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get("/{$role}/dashboard")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Mentora/Identity/RoleDashboard')
                    ->where('role.code', $role)
                    ->etc());
        }
    }

    public function test_member_cannot_open_other_roles_landing_pages(): void
    {
        $this->actingAs($this->userWithRole('member'));

        foreach (['guardian', 'editor', 'verifier', 'admin', 'superadmin'] as $role) {
            $this->get("/{$role}/dashboard")->assertForbidden();
        }
    }

    public function test_unassigned_user_cannot_enter_any_role_landing(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['guardian', 'editor', 'verifier', 'admin', 'superadmin'] as $role) {
            $this->get("/{$role}/dashboard")->assertForbidden();
        }
    }

    public function test_superadmin_does_not_implicitly_have_admin_role(): void
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_multiple_roles_prefer_superadmin_then_staff(): void
    {
        $user = $this->userWithRole('member');
        $this->assign($user, 'editor');
        $this->assign($user, 'superadmin');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('superadmin.dashboard'));
    }

    public function test_multiple_roles_prefer_editor_over_guardian_and_member(): void
    {
        $user = $this->userWithRole('guardian');
        $this->assign($user, 'member');
        $this->assign($user, 'editor');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('editor.dashboard'));
    }

    public function test_revoked_role_immediately_blocks_direct_role_dashboard(): void
    {
        $user = $this->userWithRole('editor');
        $this->actingAs($user)->get('/editor/dashboard')->assertOk();

        DB::table('user_roles')->where('user_id', $user->id)->delete();

        $this->get('/editor/dashboard')->assertForbidden();
        $this->get('/dashboard')->assertOk(); // old static placeholder only
    }

    public function test_missing_permission_blocks_matching_role_dashboard(): void
    {
        $user = $this->userWithRole('verifier');
        DB::table('role_permissions')
            ->where('role_code', 'verifier')
            ->where('permission_code', 'content.review')
            ->delete();

        $this->actingAs($user)
            ->get('/verifier/dashboard')
            ->assertForbidden();
    }

    public function test_query_string_cannot_escalate_dashboard_role(): void
    {
        $this->actingAs($this->userWithRole('member'))
            ->get('/dashboard?role=superadmin&redirect=/superadmin/users')
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_superadmin_landing_exposes_only_current_nonsecret_links(): void
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get('/superadmin/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mentora/Identity/RoleDashboard')
                ->where('quickLinks.0.href', '/superadmin/users')
                ->missing('users')
                ->missing('permissions')
                ->etc());
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $this->assign($user, $role);

        return $user;
    }

    private function assign(User $user, string $role): void
    {
        DB::table('user_roles')->insert([
            'user_id' => $user->getKey(),
            'role_code' => $role,
        ]);
    }
}
