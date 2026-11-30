<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Application\Services\MemberEducationProfileManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MemberOnboardingController extends Controller
{
    public function show(Request $request, MemberEducationProfileManager $profiles): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $profile = $profiles->getFor((int) $user->getAuthIdentifier());
        $requestedStep = $request->query('step', 1);
        $step = filter_var($requestedStep, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4],
        ]) ?: 1;

        $fields = [
            'education_level', 'study_program', 'institution_name',
            'interest_area', 'study_goal', 'target_education_level',
            'destination_scope', 'preferred_location', 'funding_preference',
        ];

        $draft = [];
        foreach ($fields as $field) {
            $draft[$field] = $profile?->{$field};
        }

        return Inertia::render('Mentora/Member/Onboarding', [
            'member' => [
                'name' => (string) $user->name,
                'email' => (string) $user->email,
            ],
            'draft' => $draft,
            'initialStep' => $step,
            'state' => [
                'completed' => $profile?->completed_at !== null,
                'skipped' => $profile?->skipped_at !== null,
            ],
        ]);
    }

    public function saveStep(
        Request $request,
        int $step,
        MemberEducationProfileManager $profiles
    ): RedirectResponse {
        $user = $request->user();
        abort_if($user === null, 403);
        abort_unless(in_array($step, [1, 2, 3], true), 404);

        // Only whitelisted fields are validated and persisted.
        $level = $request->input('education_level');
        $validated = $request->validate(
            $profiles->rulesForStep($step, $step === 1 && is_string($level) ? $level : null)
        );

        $profiles->saveStep((int) $user->getAuthIdentifier(), $validated);

        return to_route('member.onboarding', ['step' => $step + 1]);
    }

    public function complete(Request $request, MemberEducationProfileManager $profiles): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $profiles->complete((int) $user->getAuthIdentifier());

        return to_route('member.dashboard')->with('status', 'Profil pendidikan berhasil disimpan.');
    }

    public function skip(Request $request, MemberEducationProfileManager $profiles): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);
        $profiles->skip((int) $user->getAuthIdentifier());

        return to_route('member.dashboard');
    }
}
