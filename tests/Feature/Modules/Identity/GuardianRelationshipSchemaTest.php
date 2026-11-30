<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Infrastructure\Models\GuardianLinkCode;
use App\Modules\Identity\Infrastructure\Models\GuardianMemberLink;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class GuardianRelationshipSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_relationship_defaults_to_pending_with_no_access(): void
    {
        $guardian = User::factory()->create();
        $member = User::factory()->create();
        $id = $this->insertLink($guardian, $member);
        $link = GuardianMemberLink::query()->findOrFail($id);

        $this->assertSame(GuardianMemberLink::PENDING, $link->status);
        $this->assertFalse($link->can_view_profile);
        $this->assertFalse($link->can_view_progress);
        $this->assertNull($link->approved_at);
        $this->assertNull($link->rejected_at);
        $this->assertNull($link->revoked_at);
        $this->assertTrue($link->guardian->is($guardian));
        $this->assertTrue($link->member->is($member));
        $this->assertFalse($link->isFillable('status'));
        $this->assertFalse($link->isFillable('can_view_profile'));
        $this->assertFalse($link->isFillable('guardian_id'));
    }

    public function test_duplicate_pair_is_rejected(): void
    {
        $guardian = User::factory()->create();
        $member = User::factory()->create();
        $this->insertLink($guardian, $member);
        $this->expectException(QueryException::class);
        $this->insertLink($guardian, $member);
    }

    public function test_multiple_distinct_guardians_and_members_are_supported(): void
    {
        $guardian = User::factory()->create();
        $otherGuardian = User::factory()->create();
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $this->insertLink($guardian, $member);
        $this->insertLink($guardian, $otherMember);
        $this->insertLink($otherGuardian, $member);
        $this->assertDatabaseCount('guardian_member_links', 3);
    }

    public function test_code_hash_is_hidden_and_expiry_is_cast(): void
    {
        $member = User::factory()->create();
        $id = $this->insertCode($member, str_repeat('a', 64));
        $code = GuardianLinkCode::query()->findOrFail($id);
        $this->assertTrue($code->member->is($member));
        $this->assertTrue($code->expires_at->isFuture());
        $this->assertNull($code->consumed_at);
        $this->assertArrayNotHasKey('code_hash', $code->toArray());
        $this->assertFalse($code->isFillable('code_hash'));
    }

    public function test_each_member_has_one_code_slot(): void
    {
        $member = User::factory()->create();
        $this->insertCode($member, str_repeat('a', 64));
        $this->expectException(QueryException::class);
        $this->insertCode($member, str_repeat('b', 64));
    }

    public function test_code_hash_is_unique_across_members(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->insertCode($member, str_repeat('a', 64));
        $this->expectException(QueryException::class);
        $this->insertCode($other, str_repeat('a', 64));
    }

    public function test_deleting_member_cascades_only_its_relationship_records(): void
    {
        $guardian = User::factory()->create();
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $this->insertCode($member, str_repeat('a', 64));
        $this->insertCode($otherMember, str_repeat('b', 64));
        $this->insertLink($guardian, $member);
        $this->insertLink($guardian, $otherMember);
        $member->delete();
        $this->assertDatabaseMissing('guardian_member_links', ['member_id' => $member->id]);
        $this->assertDatabaseMissing('guardian_link_codes', ['member_id' => $member->id]);
        $this->assertDatabaseHas('guardian_member_links', ['member_id' => $otherMember->id]);
        $this->assertDatabaseHas('guardian_link_codes', ['member_id' => $otherMember->id]);
        $this->assertDatabaseHas('users', ['id' => $guardian->id]);
    }

    public function test_deleting_guardian_does_not_delete_member_or_code(): void
    {
        $guardian = User::factory()->create();
        $member = User::factory()->create();
        $this->insertLink($guardian, $member);
        $this->insertCode($member, str_repeat('a', 64));
        $guardian->delete();
        $this->assertDatabaseCount('guardian_member_links', 0);
        $this->assertDatabaseHas('users', ['id' => $member->id]);
        $this->assertDatabaseHas('guardian_link_codes', ['member_id' => $member->id]);
    }

    private function insertLink(User $guardian, User $member): int
    {
        return (int) DB::table('guardian_member_links')->insertGetId([
            'guardian_id' => $guardian->id,
            'member_id' => $member->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertCode(User $member, string $hash): int
    {
        return (int) DB::table('guardian_link_codes')->insertGetId([
            'member_id' => $member->id,
            'code_hash' => $hash,
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
