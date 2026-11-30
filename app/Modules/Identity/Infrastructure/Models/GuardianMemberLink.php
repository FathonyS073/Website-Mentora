<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Persistence only; status and flags are NOT authorization by themselves. */
final class GuardianMemberLink extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REVOKED = 'revoked';

    protected $table = 'guardian_member_links';

    protected $guarded = ['*'];

    protected $attributes = [
        'status' => self::PENDING,
        'can_view_profile' => false,
        'can_view_progress' => false,
    ];

    protected function casts(): array
    {
        return [
            'can_view_profile' => 'boolean',
            'can_view_progress' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }
}
