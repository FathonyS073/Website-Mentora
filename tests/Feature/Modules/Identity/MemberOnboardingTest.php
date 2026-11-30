<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Infrastructure\Models\MemberEducationProfile;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class MemberOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
        // Prevent test-order dependence on a previously built Vite manifest.
        $this->withoutVite();
    }

    public function test_guest_cannot_view_or_submit_onboarding(): void
    {
        $this->get('/member/onboarding')->assertRedirect(route('login'));
        $this->post('/member/onboarding/steps/1', $this->education())->assertRedirect(route('login'));
        $this->post('/member/onboarding/complete')->assertRedirect(route('login'));
    }

    public function test_member_can_view_empty_onboarding_without_creating_profile(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->get('/member/onboarding')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mentora/Member/Onboarding')
                ->where('member.name', $member->name)
                ->where('member.email', $member->email)
                ->where('initialStep', 1)
                ->where('draft.education_level', null)
                ->where('state.completed', false)
                ->etc());

        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_guardian_and_staff_roles_are_forbidden(): void
    {
        foreach (['guardian', 'editor', 'verifier', 'admin', 'superadmin'] as $role) {
            $this->actingAs($this->withRole($role))->get('/member/onboarding')->assertForbidden();
            $this->post('/member/onboarding/steps/1', $this->education())->assertForbidden();
        }
        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_unassigned_user_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/member/onboarding')->assertForbidden();
    }

    public function test_unverified_member_must_verify_email(): void
    {
        $member = $this->withRole('member', false);
        $this->actingAs($member)->get('/member/onboarding')
            ->assertRedirect(route('verification.notice'));
        $this->post('/member/onboarding/steps/1', $this->education())
            ->assertRedirect(route('verification.notice'));
    }

    public function test_step_one_saves_current_member_education(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/steps/1', $this->education())
            ->assertRedirect(route('member.onboarding', ['step' => 2]));

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id,
            'education_level' => 's1',
            'study_program' => 'Teknik Informatika',
        ]);
    }

    public function test_step_one_requires_program_for_higher_education(): void
    {
        $this->actingAs($this->withRole('member'))
            ->post('/member/onboarding/steps/1', ['education_level' => 's2'])
            ->assertSessionHasErrors('study_program');
        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_step_one_allows_primary_school_without_study_program(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/steps/1', [
            'education_level' => 'sd', 'study_program' => '',
        ])->assertRedirect(route('member.onboarding', ['step' => 2]));

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id,
            'education_level' => 'sd',
        ]);
    }

    public function test_step_one_rejects_invalid_and_array_values_without_server_error(): void
    {
        $this->actingAs($this->withRole('member'))
            ->post('/member/onboarding/steps/1', ['education_level' => ['s1']])
            ->assertSessionHasErrors('education_level');

        $this->post('/member/onboarding/steps/1', ['education_level' => 'superadmin'])
            ->assertSessionHasErrors('education_level');

        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_step_two_saves_interests_and_goal(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/steps/2', $this->interests())
            ->assertRedirect(route('member.onboarding', ['step' => 3]));

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id,
            'target_education_level' => 's2',
            'interest_area' => 'Computer Vision',
        ]);
    }

    public function test_step_two_rejects_missing_goal_and_unknown_target_level(): void
    {
        $this->actingAs($this->withRole('member'))->post('/member/onboarding/steps/2', [
            'interest_area' => 'Teknologi',
            'target_education_level' => 'internal-admin',
        ])->assertSessionHasErrors(['study_goal', 'target_education_level']);
    }

    public function test_step_three_saves_preferences(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/steps/3', $this->preferences())
            ->assertRedirect(route('member.onboarding', ['step' => 4]));

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id,
            'destination_scope' => 'both',
            'funding_preference' => 'fully_funded',
        ]);
    }

    public function test_step_three_rejects_unrecognized_preferences(): void
    {
        $this->actingAs($this->withRole('member'))->post('/member/onboarding/steps/3', [
            'destination_scope' => 'any_location_fake',
            'funding_preference' => 'all_the_money',
        ])->assertSessionHasErrors(['destination_scope', 'funding_preference']);
    }

    public function test_repeated_steps_update_same_profile_instead_of_duplicates(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/steps/1', $this->education());
        $this->post('/member/onboarding/steps/1', [
            'education_level' => 's1',
            'study_program' => 'Sistem Informasi',
        ]);
        $this->assertDatabaseCount('member_education_profiles', 1);
        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id, 'study_program' => 'Sistem Informasi',
        ]);
    }

    public function test_posted_user_id_and_status_cannot_change_other_account(): void
    {
        $member = $this->withRole('member');
        $other = $this->withRole('member');
        MemberEducationProfile::query()->create([
            'user_id' => $other->id,
            'education_level' => 's3',
            'study_program' => 'Biologi',
        ]);

        $this->actingAs($member)->post('/member/onboarding/steps/1', array_merge($this->education(), [
            'user_id' => $other->id,
            'completed_at' => now()->toDateTimeString(),
            'role_code' => 'superadmin',
        ]))->assertRedirect(route('member.onboarding', ['step' => 2]));

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $other->id, 'education_level' => 's3', 'study_program' => 'Biologi',
        ]);
        $this->assertNull(MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail()->completed_at);
    }

    public function test_cannot_complete_profile_before_required_steps(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/complete')
            ->assertSessionHasErrors('education_level');

        $this->post('/member/onboarding/steps/1', $this->education());
        $this->post('/member/onboarding/complete')
            ->assertSessionHasErrors(['interest_area', 'destination_scope']);

        $this->assertNull(MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail()->completed_at);
    }

    public function test_complete_marks_profile_only_after_all_required_fields_are_valid(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member);
        $this->fillAllSteps();

        $this->post('/member/onboarding/complete')->assertRedirect(route('member.dashboard'));

        $profile = MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNotNull($profile->completed_at);
        $this->assertNull($profile->skipped_at);
    }

    public function test_skip_works_without_initial_profile_but_does_not_complete(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->post('/member/onboarding/skip')
            ->assertRedirect(route('member.dashboard'));

        $profile = MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNotNull($profile->skipped_at);
        $this->assertNull($profile->completed_at);
    }

    public function test_skip_keeps_earlier_draft_and_does_not_downgrade_completed_profile(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member);
        $this->post('/member/onboarding/steps/1', $this->education());
        $this->post('/member/onboarding/skip');

        $this->assertDatabaseHas('member_education_profiles', [
            'user_id' => $member->id, 'education_level' => 's1',
        ]);
        $this->fillAllSteps();
        $this->post('/member/onboarding/complete');
        $this->post('/member/onboarding/skip');

        $profile = MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNotNull($profile->completed_at);
        $this->assertNull($profile->skipped_at);
    }

    public function test_editing_after_completion_requires_confirmation_again(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member);
        $this->fillAllSteps();
        $this->post('/member/onboarding/complete');
        $this->post('/member/onboarding/steps/2', [
            'interest_area' => 'Energi terbarukan',
            'study_goal' => 'Melanjutkan studi',
            'target_education_level' => 's2',
        ]);

        $profile = MemberEducationProfile::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertNull($profile->completed_at);
        $this->assertSame('Energi terbarukan', $profile->interest_area);
    }

    public function test_revoked_member_role_denies_writes_immediately(): void
    {
        $member = $this->withRole('member');
        $this->actingAs($member)->get('/member/onboarding')->assertOk();
        DB::table('user_roles')->where('user_id', $member->id)->delete();
        $this->post('/member/onboarding/steps/1', $this->education())->assertForbidden();
        $this->post('/member/onboarding/skip')->assertForbidden();
        $this->assertDatabaseCount('member_education_profiles', 0);
    }

    public function test_unknown_step_is_404(): void
    {
        $this->actingAs($this->withRole('member'))->post('/member/onboarding/steps/99', $this->education())
            ->assertNotFound();
    }

    public function test_step_query_is_bounded_and_does_not_escalate_access(): void
    {
        $this->actingAs($this->withRole('member'))
            ->get('/member/onboarding?step=1000')
            ->assertInertia(fn (Assert $page) => $page->component('Mentora/Member/Onboarding')->where('initialStep', 1)->etc());
    }

    private function withRole(string $role, bool $verified = true): User
    {
        $user = $verified ? User::factory()->create() : User::factory()->unverified()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
        return $user;
    }

    private function education(): array
    {
        return ['education_level' => 's1', 'study_program' => 'Teknik Informatika', 'institution_name' => 'Universitas Contoh'];
    }

    private function interests(): array
    {
        return [
            'interest_area' => 'Computer Vision',
            'study_goal' => 'Melanjutkan studi dengan beasiswa',
            'target_education_level' => 's2',
        ];
    }

    private function preferences(): array
    {
        return [
            'destination_scope' => 'both',
            'preferred_location' => 'Indonesia / Jepang',
            'funding_preference' => 'fully_funded',
        ];
    }

    private function fillAllSteps(): void
    {
        $this->post('/member/onboarding/steps/1', $this->education());
        $this->post('/member/onboarding/steps/2', $this->interests());
        $this->post('/member/onboarding/steps/3', $this->preferences());
    }
}
