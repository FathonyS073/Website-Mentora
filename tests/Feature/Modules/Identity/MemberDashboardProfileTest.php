<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MemberDashboardProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
        $this->withoutVite();
    }

    public function test_empty_dashboard_is_read_only_and_has_zero_progress(): void
    {
        $this->actingAs($this->member())->get('/member/dashboard')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Mentora/Member/Dashboard')
                ->where('educationProfile.status', 'not_started')->where('educationProfile.percent', 0)
                ->where('educationProfile.resumeStep', 1)->where('educationProfile.fields.education_level', null)
                ->missing('educationProfile.user_id')->missing('educationProfile.fields.user_id')->etc());
        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_tertiary_draft_counts_required_program_and_resumes_step_two(): void
    {
        $this->actingAs($this->member());
        $this->post('/member/onboarding/steps/1', ['education_level' => 's1', 'study_program' => 'Informatika'])->assertRedirect();
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.status', 'draft')->where('educationProfile.percent', 29)
            ->where('educationProfile.validRequired', 2)->where('educationProfile.totalRequired', 7)
            ->where('educationProfile.resumeStep', 2)->etc());
    }

    public function test_school_profile_does_not_require_program_or_optional_fields(): void
    {
        $this->actingAs($this->member());
        $this->fillSteps('sd');
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.percent', 100)->where('educationProfile.totalRequired', 6)
            ->where('educationProfile.fields.study_program', null)
            ->where('educationProfile.status', 'pending_confirmation')->where('educationProfile.resumeStep', 4)->etc());
        $this->post('/member/onboarding/complete')->assertRedirect(route('member.dashboard'));
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.status', 'complete')->where('educationProfile.resumeStep', 1)->etc());
    }

    public function test_skip_keeps_draft_and_resume_position(): void
    {
        $this->actingAs($this->member());
        $this->post('/member/onboarding/steps/1', ['education_level' => 's1', 'study_program' => 'Informatika'])->assertRedirect();
        $this->post('/member/onboarding/skip')->assertRedirect(route('member.dashboard'));
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.status', 'skipped')->where('educationProfile.percent', 29)
            ->where('educationProfile.resumeStep', 2)->etc());
    }

    public function test_completed_profile_refreshes_and_requires_reconfirmation_after_edit(): void
    {
        $this->actingAs($this->member());
        $this->fillSteps('s1');
        $this->post('/member/onboarding/complete')->assertRedirect(route('member.dashboard'));
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.status', 'complete')->where('educationProfile.percent', 100)
            ->where('educationProfile.fields.interest_area', 'Teknologi')->etc());
        $this->post('/member/onboarding/steps/2', ['interest_area' => 'Energi', 'study_goal' => 'Riset', 'target_education_level' => 's2'])->assertRedirect();
        $this->get('/member/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('educationProfile.status', 'pending_confirmation')->where('educationProfile.percent', 100)
            ->where('educationProfile.resumeStep', 4)->where('educationProfile.fields.interest_area', 'Energi')->etc());
    }

    public function test_other_members_profile_is_not_exposed_by_query_parameter(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $this->actingAs($owner);
        $this->fillSteps('s1');
        $this->post('/member/onboarding/complete')->assertRedirect();
        $this->actingAs($other)->get('/member/dashboard?user_id='.$owner->id)->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('member.name', $other->name)
                ->where('educationProfile.status', 'not_started')
                ->where('educationProfile.fields.interest_area', null)->etc());
        $this->assertDatabaseCount('member_education_profiles', 1);
    }

    public function test_member_without_profile_view_permission_is_forbidden(): void
    {
        $this->actingAs($this->member());
        DB::table('role_permissions')->where('role_code', 'member')->where('permission_code', 'profile.view')->delete();
        $this->get('/member/dashboard')->assertForbidden();
    }

    private function member(): User
    {
        $user = User::factory()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => 'member']);
        return $user;
    }

    private function fillSteps(string $level): void
    {
        $education = ['education_level' => $level];
        if ($level === 's1') {
            $education['study_program'] = 'Informatika';
        }
        $this->post('/member/onboarding/steps/1', $education)->assertRedirect();
        $this->post('/member/onboarding/steps/2', ['interest_area' => 'Teknologi', 'study_goal' => 'Melanjutkan studi', 'target_education_level' => 's2'])->assertRedirect();
        $this->post('/member/onboarding/steps/3', ['destination_scope' => 'both', 'funding_preference' => 'fully_funded'])->assertRedirect();
    }
}
