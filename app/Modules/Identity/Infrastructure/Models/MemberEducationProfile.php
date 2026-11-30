<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Profile data is owned by a single authenticated Member.
 * Never bind this model directly from a user-supplied {user} parameter.
 */
final class MemberEducationProfile extends Model
{
    protected $table = 'member_education_profiles';

    protected $fillable = [
        'user_id', 'education_level', 'study_program', 'institution_name',
        'interest_area', 'study_goal', 'target_education_level',
        'destination_scope', 'preferred_location', 'funding_preference',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }
}
