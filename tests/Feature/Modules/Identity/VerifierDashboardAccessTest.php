<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Application\Services\VerifierDashboardReader;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class VerifierDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
    }

    private function user(string $role, bool $verified = true): User
    {
        $user = $verified ? User::factory()->create() : User::factory()->unverified()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
        return $user;
    }

    public function test_verifier_receives_only_allowlisted_permissions(): void
    {
        $this->actingAs($this->user('verifier'))->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Mentora/Identity/RoleDashboard')
                ->where('role.code', 'verifier')
                ->where('verifierDashboard', ['access' => ['review' => true, 'viewProfile' => true, 'updateProfile' => true]])
                ->missing('guardianDashboard')->missing('editorDashboard')->missing('editorPublicContent')->etc());
    }

    public function test_permission_revocation_is_reflected_and_gate_is_preserved(): void
    {
        $this->actingAs($this->user('verifier'));
        $this->get('/verifier/dashboard')->assertOk();
        DB::table('role_permissions')->where('role_code', 'verifier')->where('permission_code', 'profile.update')->delete();
        $this->get('/verifier/dashboard?updateProfile=1')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('verifierDashboard.access.updateProfile', false)
                ->where('verifierDashboard.access.review', true)->etc());
        DB::table('role_permissions')->where('role_code', 'verifier')->where('permission_code', 'content.review')->delete();
        $this->get('/verifier/dashboard?review=1')->assertForbidden();
    }

    public function test_guest_unverified_and_other_roles_are_denied(): void
    {
        $this->get('/verifier/dashboard')->assertRedirect(route('login'));
        $this->actingAs($this->user('verifier', false))->get('/verifier/dashboard')->assertRedirect(route('verification.notice'));
        foreach (['member', 'guardian', 'editor', 'admin', 'superadmin'] as $role) {
            $this->actingAs($this->user($role))->get('/verifier/dashboard')->assertForbidden();
        }
    }

    public function test_other_dashboard_does_not_receive_verifier_payload(): void
    {
        $this->actingAs($this->user('editor'))->get('/editor/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->missing('verifierDashboard')->etc());
    }

    public function test_reader_direct_call_denies_non_verifier(): void
    {
        $user = $this->user('superadmin');
        $this->expectException(HttpException::class);
        app(VerifierDashboardReader::class)->forVerifier((int) $user->id);
    }

    public function test_revoked_role_denies_next_request(): void
    {
        $user = $this->user('verifier');
        $this->actingAs($user)->get('/verifier/dashboard')->assertOk();
        DB::table('user_roles')->where('user_id', $user->id)->delete();
        $this->get('/verifier/dashboard')->assertForbidden();
    }

    public function test_additional_roles_do_not_expose_unrelated_permissions(): void
    {
        $user = $this->user('verifier');
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => 'editor']);
        $this->actingAs($user)->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifierDashboard', ['access' => ['review' => true, 'viewProfile' => true, 'updateProfile' => true]])
                ->missing('editorDashboard')->etc());
    }
}
