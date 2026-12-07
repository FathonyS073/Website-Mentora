<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Application\Services\EditorDashboardReader;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class EditorDashboardAccessTest extends TestCase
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

    public function test_editor_receives_only_allowlisted_draft_permissions(): void
    {
        $this->actingAs($this->user('editor'))->get('/editor/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Mentora/Identity/RoleDashboard')
                ->where('role.code', 'editor')
                ->where('editorDashboard', ['draftAccess' => ['scholarship' => true, 'article' => true, 'event' => true]])
                ->missing('guardianDashboard')->etc());
    }

    public function test_permission_revocation_is_reflected_and_route_gate_preserved(): void
    {
        $this->actingAs($this->user('editor'));
        $this->get('/editor/dashboard')->assertOk();
        DB::table('role_permissions')->where('role_code', 'editor')->where('permission_code', 'content.event.draft')->delete();
        $this->get('/editor/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('editorDashboard.draftAccess.event', false)->where('editorDashboard.draftAccess.article', true)->etc());
        DB::table('role_permissions')->where('role_code', 'editor')->where('permission_code', 'content.article.draft')->delete();
        $this->get('/editor/dashboard')->assertForbidden();
    }

    public function test_guest_unverified_and_other_roles_are_denied(): void
    {
        $this->get('/editor/dashboard')->assertRedirect(route('login'));
        $this->actingAs($this->user('editor', false))->get('/editor/dashboard')->assertRedirect(route('verification.notice'));
        foreach (['member', 'guardian', 'verifier', 'admin', 'superadmin'] as $role) {
            $this->actingAs($this->user($role))->get('/editor/dashboard')->assertForbidden();
        }
    }

    public function test_query_cannot_override_permission_summary(): void
    {
        DB::table('role_permissions')->where('role_code', 'editor')->where('permission_code', 'content.scholarship.draft')->delete();
        $this->actingAs($this->user('editor'))->get('/editor/dashboard?role=superadmin&scholarship=1')
            ->assertInertia(fn (Assert $page) => $page->where('role.code', 'editor')
                ->where('editorDashboard.draftAccess.scholarship', false)->etc());
    }

    public function test_other_dashboard_does_not_receive_editor_payload(): void
    {
        $this->actingAs($this->user('verifier'))->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->missing('editorDashboard')->etc());
    }

    public function test_reader_direct_call_denies_non_editor(): void
    {
        $user = $this->user('superadmin');
        $this->expectException(HttpException::class);
        app(EditorDashboardReader::class)->forEditor((int) $user->id);
    }

    public function test_revoked_role_denies_next_request(): void
    {
        $user = $this->user('editor');
        $this->actingAs($user)->get('/editor/dashboard')->assertOk();
        DB::table('user_roles')->where('user_id', $user->id)->delete();
        $this->get('/editor/dashboard')->assertForbidden();
    }
}
