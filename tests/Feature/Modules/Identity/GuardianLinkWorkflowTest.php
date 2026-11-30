<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class GuardianLinkWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
        $this->withoutVite();
    }

    private function account(string $role, bool $verified = true): User
    {
        $user = $verified ? User::factory()->create() : User::factory()->unverified()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
        return $user;
    }

    private function issue(User $member): string
    {
        $key = 'mentora.guardian_code.'.$member->id;
        $this->actingAs($member)->post('/member/guardian-links/code')
            ->assertRedirect(route('member.guardian-links'))->assertSessionHas($key);
        $code = session($key);
        $this->assertMatchesRegularExpression('/^MTR-[A-F0-9]{32}$/', $code);
        return $code;
    }

    private function requestLink(User $member, User $guardian): int
    {
        $code = $this->issue($member);
        $this->actingAs($guardian)->post('/guardian/links/redeem', ['code' => $code])
            ->assertRedirect(route('guardian.links'))->assertSessionHasNoErrors();
        return (int) DB::table('guardian_member_links')->where('member_id', $member->id)->where('guardian_id', $guardian->id)->value('id');
    }

    public function test_routes_enforce_authentication_role_and_verified_email(): void
    {
        $this->get('/member/guardian-links')->assertRedirect(route('login'));
        $this->post('/guardian/links/redeem', ['code' => 'x'])->assertRedirect(route('login'));
        $this->actingAs($this->account('member'))->get('/guardian/links')->assertForbidden();
        $this->actingAs($this->account('guardian'))->post('/member/guardian-links/code')->assertForbidden();
        $this->actingAs($this->account('superadmin'))->get('/guardian/links')->assertForbidden();
        $this->actingAs($this->account('guardian', false))->get('/guardian/links')->assertRedirect(route('verification.notice'));
    }

    public function test_code_is_hashed_shown_once_and_rotation_invalidates_previous_code(): void
    {
        $member = $this->account('member');
        $first = $this->issue($member);
        $this->assertDatabaseHas('guardian_link_codes', ['member_id' => $member->id, 'code_hash' => hash('sha256', $first)]);
        $this->get('/member/guardian-links')->assertInertia(fn (Assert $page) => $page->component('Mentora/Identity/GuardianLinks')->where('issuedCode', $first)->etc());
        $this->get('/member/guardian-links')->assertInertia(fn (Assert $page) => $page->where('issuedCode', null)->etc());
        $next = $this->issue($member);
        $this->assertNotSame($first, $next);
        $this->assertDatabaseCount('guardian_link_codes', 1);
        $this->actingAs($this->account('guardian'))->post('/guardian/links/redeem', ['code' => $first])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('guardian_member_links', 0);
    }

    public function test_expired_and_malformed_codes_do_not_create_links(): void
    {
        $code = $this->issue($this->account('member'));
        $this->travel(16)->minutes();
        $this->actingAs($this->account('guardian'))->post('/guardian/links/redeem', ['code' => $code])->assertSessionHasErrors('code');
        $this->post('/guardian/links/redeem', ['code' => ['malformed']])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('guardian_member_links', 0);
    }

    public function test_redeem_is_single_use_and_cannot_grant_access_or_reveal_member_identity(): void
    {
        $member = $this->account('member');
        $guardian = $this->account('guardian');
        $code = $this->issue($member);
        $this->actingAs($guardian)->post('/guardian/links/redeem', ['code' => strtolower($code), 'status' => 'approved', 'can_view_profile' => true])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('guardian_member_links', ['guardian_id' => $guardian->id, 'member_id' => $member->id, 'status' => 'pending', 'can_view_profile' => false, 'can_view_progress' => false]);
        $this->get('/guardian/links')->assertInertia(fn (Assert $page) => $page->where('links.0.name', null)->where('links.0.email', null)->missing('links.0.member_id')->etc());
        $this->actingAs($this->account('guardian'))->post('/guardian/links/redeem', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('guardian_member_links', 1);
    }

    public function test_only_owner_can_approve_with_selected_scope_then_revoke(): void
    {
        $member = $this->account('member');
        $guardian = $this->account('guardian');
        $id = $this->requestLink($member, $guardian);
        $url = '/member/guardian-links/'.$id.'/decision';
        $this->actingAs($guardian)->post($url, ['action' => 'approve', 'can_view_profile' => true])->assertForbidden();
        $this->actingAs($this->account('member'))->post($url, ['action' => 'approve', 'can_view_profile' => true])->assertNotFound();
        $this->actingAs($member)->post($url, ['action' => 'approve'])->assertSessionHasErrors('decision');
        $this->post($url, ['action' => 'approve', 'can_view_profile' => true, 'can_view_progress' => false])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('guardian_member_links', ['id' => $id, 'status' => 'approved', 'can_view_profile' => true, 'can_view_progress' => false]);
        $this->actingAs($guardian)->get('/guardian/links')->assertInertia(fn (Assert $page) => $page->where('links.0.name', $member->name)->where('links.0.email', null)->missing('links.0.educationProfile')->etc());
        $this->actingAs($member)->post($url, ['action' => 'revoke'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('guardian_member_links', ['id' => $id, 'status' => 'revoked', 'can_view_profile' => false, 'can_view_progress' => false]);
        $this->actingAs($guardian)->get('/guardian/links')->assertInertia(fn (Assert $page) => $page->where('links.0.name', null)->where('links.0.can_view_profile', false)->etc());
    }

    public function test_rejection_requires_fresh_code_to_reopen_pair(): void
    {
        $member = $this->account('member');
        $guardian = $this->account('guardian');
        $id = $this->requestLink($member, $guardian);
        $this->actingAs($member)->post('/member/guardian-links/'.$id.'/decision', ['action' => 'reject'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('guardian_member_links', ['id' => $id, 'status' => 'rejected']);
        $this->assertSame($id, $this->requestLink($member, $guardian));
        $this->assertDatabaseHas('guardian_member_links', ['id' => $id, 'status' => 'pending', 'rejected_at' => null]);
        $this->assertDatabaseCount('guardian_member_links', 1);
    }

    public function test_revoked_role_and_missing_permission_deny_access(): void
    {
        $member = $this->account('member');
        $guardian = $this->account('guardian');
        $id = $this->requestLink($member, $guardian);
        DB::table('user_roles')->where('user_id', $guardian->id)->delete();
        $this->actingAs($guardian)->get('/guardian/links')->assertForbidden();
        $this->actingAs($member)->post('/member/guardian-links/'.$id.'/decision', ['action' => 'approve', 'can_view_progress' => true])->assertSessionHasErrors('decision');
        DB::table('role_permissions')->where('role_code', 'member')->where('permission_code', 'profile.update')->delete();
        $this->post('/member/guardian-links/code')->assertForbidden();
    }

    public function test_other_members_and_guardians_cannot_list_unrelated_links(): void
    {
        $this->requestLink($this->account('member'), $this->account('guardian'));
        $this->actingAs($this->account('member'))->get('/member/guardian-links?member_id=1')->assertInertia(fn (Assert $page) => $page->has('links', 0)->etc());
        $this->actingAs($this->account('guardian'))->get('/guardian/links?guardian_id=2')->assertInertia(fn (Assert $page) => $page->has('links', 0)->etc());
    }

    public function test_same_account_cannot_link_to_itself(): void
    {
        $member = $this->account('member');
        DB::table('user_roles')->insert(['user_id' => $member->id, 'role_code' => 'guardian']);
        $code = $this->issue($member);
        $this->post('/guardian/links/redeem', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('guardian_member_links', 0);
    }
}
