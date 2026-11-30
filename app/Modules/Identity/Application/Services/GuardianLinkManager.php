<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Services;

use App\Modules\Identity\Domain\Contracts\RbacAccessReader;
use App\Modules\Identity\Infrastructure\Models\GuardianLinkCode;
use App\Modules\Identity\Infrastructure\Models\GuardianMemberLink as Link;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** All ownership and state transitions are checked server-side. */
final class GuardianLinkManager
{
    public function __construct(private readonly RbacAccessReader $access) {}

    public function eligible(int $id, string $role, bool $write = false): bool
    {
        return $this->access->hasRole($id, $role)
            && $this->access->hasPermission($id, $role === 'guardian' ? 'guardian.links.view' : 'profile.view')
            && (!$write || $this->access->hasPermission($id, 'profile.update'))
            && DB::table('users')->where('id', $id)->whereNotNull('email_verified_at')->exists();
    }

    public function issue(int $member): string
    {
        return DB::transaction(function () use ($member): string {
            $this->lockUsers([$member]);
            abort_unless($this->eligible($member, 'member', true), 403);
            // 128 bits of entropy; never store plaintext in the relationship tables.
            $code = 'MTR-'.strtoupper(bin2hex(random_bytes(16)));
            $slot = GuardianLinkCode::query()->where('member_id', $member)->firstOrNew();
            $slot->forceFill([
                'member_id' => $member, 'code_hash' => hash('sha256', $code),
                'expires_at' => now()->addMinutes(15), 'consumed_at' => null,
            ])->save();
            return $code;
        }, 3);
    }

    public function redeem(int $guardian, string $code): void
    {
        abort_unless($this->eligible($guardian, 'guardian', true), 403);
        $code = strtoupper(trim($code));
        if (!preg_match('/\AMTR-[A-F0-9]{32}\z/', $code)) {
            $this->invalidCode();
        }
        $hash = hash('sha256', $code);
        DB::transaction(function () use ($guardian, $hash): void {
            $member = GuardianLinkCode::query()->where('code_hash', $hash)->value('member_id');
            if ($member === null || (int) $member === $guardian) {
                $this->invalidCode();
            }
            $member = (int) $member;
            // All mutations lock the same account rows in ascending order.
            $this->lockUsers([$guardian, $member]);
            abort_unless($this->eligible($guardian, 'guardian', true), 403);
            $slot = GuardianLinkCode::query()->where('member_id', $member)
                ->where('code_hash', $hash)->lockForUpdate()->first();
            if (!$slot || $slot->consumed_at !== null || $slot->expires_at->lte(now())
                || !$this->eligible($member, 'member')) {
                $this->invalidCode();
            }
            $link = Link::query()->where('guardian_id', $guardian)->where('member_id', $member)->lockForUpdate()->firstOrNew();
            if ($link->exists && in_array($link->status, [Link::PENDING, Link::APPROVED], true)) {
                $this->invalidCode();
            }
            $link->forceFill([
                'guardian_id' => $guardian, 'member_id' => $member, 'status' => Link::PENDING,
                'can_view_profile' => false, 'can_view_progress' => false,
                'approved_at' => null, 'rejected_at' => null, 'revoked_at' => null,
            ])->save();
            $slot->forceFill(['consumed_at' => now()])->save();
        }, 3);
    }

    public function decide(int $member, int $id, string $action, bool $profile = false, bool $progress = false): void
    {
        abort_unless($this->eligible($member, 'member', true), 403);
        DB::transaction(function () use ($member, $id, $action, $profile, $progress): void {
            $guardian = Link::query()->where('member_id', $member)->whereKey($id)->value('guardian_id');
            abort_if($guardian === null, 404);
            $guardian = (int) $guardian;
            $this->lockUsers([$member, $guardian]);
            abort_unless($this->eligible($member, 'member', true), 403);
            $link = Link::query()->where('member_id', $member)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($action === 'approve' && $link->status === Link::PENDING && $this->eligible($guardian, 'guardian')) {
                if (!$profile && !$progress) {
                    throw ValidationException::withMessages(['decision' => 'Pilih minimal satu izin pendampingan.']);
                }
                $link->forceFill(['status' => Link::APPROVED, 'can_view_profile' => $profile,
                    'can_view_progress' => $progress, 'approved_at' => now()])->save();
                return;
            }
            if ($action === 'reject' && $link->status === Link::PENDING) {
                $link->forceFill(['status' => Link::REJECTED, 'can_view_profile' => false,
                    'can_view_progress' => false, 'rejected_at' => now()])->save();
                return;
            }
            if ($action === 'revoke' && $link->status === Link::APPROVED) {
                $link->forceFill(['status' => Link::REVOKED, 'can_view_profile' => false,
                    'can_view_progress' => false, 'revoked_at' => now()])->save();
                return;
            }
            throw ValidationException::withMessages(['decision' => 'Permintaan tidak dapat diproses pada status atau akses saat ini. Muat ulang halaman.']);
        }, 3);
    }

    private function lockUsers(array $ids): void
    {
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);
        foreach ($ids as $id) {
            abort_if(DB::table('users')->where('id', $id)->lockForUpdate()->first(['id']) === null, 404);
        }
    }

    private function invalidCode(): never
    {
        throw ValidationException::withMessages(['code' => 'Kode tidak valid, kedaluwarsa, telah digunakan, atau hubungan sudah tersedia.']);
    }
}
