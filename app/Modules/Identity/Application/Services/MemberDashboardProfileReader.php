<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use Illuminate\Support\Facades\Validator;

/** Read-only projection for the authenticated Member dashboard. */
final class MemberDashboardProfileReader
{
    private const FIELDS = [
        'education_level', 'study_program', 'institution_name',
        'interest_area', 'study_goal', 'target_education_level',
        'destination_scope', 'preferred_location', 'funding_preference',
    ];

    public function __construct(private readonly MemberEducationProfileManager $profiles)
    {
    }

    /** @return array<string, mixed> */
    public function summaryFor(int $userId): array
    {
        $profile = $this->profiles->getFor($userId);
        $data = array_fill_keys(self::FIELDS, null);
        foreach (self::FIELDS as $field) {
            $data[$field] = $profile?->{$field};
        }

        $required = [
            'education_level', 'interest_area', 'study_goal',
            'target_education_level', 'destination_scope', 'funding_preference',
        ];
        if (MemberEducationProfileManager::requiresStudyProgram($data['education_level'])) {
            $required[] = 'study_program';
        }

        $rules = [];
        $resumeStep = 4;
        for ($step = 1; $step <= 3; $step++) {
            $stepRules = $this->profiles->rulesForStep($step, $data['education_level']);
            $rules = array_merge($rules, $stepRules);
            if ($resumeStep === 4 && Validator::make($data, $stepRules)->fails()) {
                $resumeStep = $step;
            }
        }

        $validator = Validator::make($data, $rules);
        $valid = $validator->passes();
        $errors = $validator->errors();
        $filled = count(array_filter($required, static fn (string $field): bool => ! $errors->has($field)));
        $total = count($required);
        $completed = $valid && $profile?->completed_at !== null;

        $status = match (true) {
            $completed => 'complete',
            $valid => 'pending_confirmation',
            $profile === null => 'not_started',
            $profile->skipped_at !== null => 'skipped',
            default => 'draft',
        };

        return [
            'fields' => $data,
            'status' => $status,
            'percent' => (int) round(100 * $filled / $total),
            'validRequired' => $filled,
            'totalRequired' => $total,
            'resumeStep' => $completed ? 1 : $resumeStep,
        ];
    }
}
