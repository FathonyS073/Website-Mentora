<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Infrastructure\Models\MemberEducationProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * S2-02B: server-owned persistence and completion verification.
 * Account data (name/email) remains in users; this table holds education preferences only.
 */
final class MemberEducationProfileManager
{
    public const LEVELS = [
        'sd', 'smp', 'sma', 'smk', 'd1', 'd2', 'd3', 'd4', 's1', 's2', 's3',
    ];

    public const DESTINATIONS = ['indonesia', 'overseas', 'both'];
    public const FUNDING = ['fully_funded', 'partially_funded', 'any'];

    public function getFor(int $userId): ?MemberEducationProfile
    {
        return MemberEducationProfile::query()->where('user_id', $userId)->first();
    }

    public static function requiresStudyProgram(?string $level): bool
    {
        return in_array($level, ['d1', 'd2', 'd3', 'd4', 's1', 's2', 's3'], true);
    }

    /** @return array<string, mixed> */
    public function rulesForStep(int $step, ?string $educationLevel = null): array
    {
        return match ($step) {
            1 => [
                'education_level' => ['required', 'string', Rule::in(self::LEVELS)],
                'study_program' => [
                    Rule::requiredIf(self::requiresStudyProgram($educationLevel)),
                    'nullable', 'string', 'max:150',
                ],
                'institution_name' => ['nullable', 'string', 'max:180'],
            ],
            2 => [
                'interest_area' => ['required', 'string', 'max:140'],
                'study_goal' => ['required', 'string', 'max:260'],
                'target_education_level' => ['required', 'string', Rule::in(self::LEVELS)],
            ],
            3 => [
                'destination_scope' => ['required', 'string', Rule::in(self::DESTINATIONS)],
                'preferred_location' => ['nullable', 'string', 'max:160'],
                'funding_preference' => ['required', 'string', Rule::in(self::FUNDING)],
            ],
            default => throw new \InvalidArgumentException('Unknown onboarding step.'),
        };
    }

    /** @param array<string, mixed> $validated */
    public function saveStep(int $userId, array $validated): void
    {
        DB::transaction(function () use ($userId, $validated): void {
            // Lock the owner row to serialize overlapping onboarding submissions.
            $this->lockOwner($userId);
            $profile = MemberEducationProfile::query()->firstOrNew(['user_id' => $userId]);
            $profile->fill($validated);
            // Any edit requires reconfirmation at step 4.
            $profile->completed_at = null;
            $profile->skipped_at = null;
            $profile->save();
        });
    }

    public function complete(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $this->lockOwner($userId);
            $profile = $this->getFor($userId);

            if ($profile === null) {
                throw ValidationException::withMessages([
                    'education_level' => 'Lengkapi data pendidikan sebelum menyelesaikan onboarding.',
                ]);
            }

            $data = $profile->only([
                'education_level', 'study_program', 'institution_name',
                'interest_area', 'study_goal', 'target_education_level',
                'destination_scope', 'preferred_location', 'funding_preference',
            ]);

            $rules = array_merge(
                $this->rulesForStep(1, $profile->education_level),
                $this->rulesForStep(2),
                $this->rulesForStep(3),
            );

            // Never trust a client-side 'completed' checkbox or step index.
            Validator::make($data, $rules)->validate();

            $profile->completed_at = now();
            $profile->skipped_at = null;
            $profile->save();
        });
    }

    public function skip(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $this->lockOwner($userId);
            $profile = MemberEducationProfile::query()->firstOrNew(['user_id' => $userId]);

            // Skipping a previously completed profile must not revoke completion.
            if ($profile->completed_at === null) {
                $profile->skipped_at = now();
                $profile->save();
            }
        });
    }

    private function lockOwner(int $userId): void
    {
        $found = DB::table('users')->where('id', $userId)->lockForUpdate()->first(['id']);
        abort_if($found === null, 403);
    }
}
