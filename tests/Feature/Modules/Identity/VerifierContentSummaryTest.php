<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Identity;

use App\Models\User;
use App\Modules\Article\Infrastructure\Models\Article;
use App\Modules\Event\Infrastructure\Models\Event;
use App\Modules\Scholarship\Infrastructure\Models\Scholarship;
use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class VerifierContentSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacPermissionSeeder::class);
    }

    private function user(string $role = 'verifier', bool $verified = true): User
    {
        $user = $verified ? User::factory()->create() : User::factory()->unverified()->create();
        DB::table('user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
        return $user;
    }

    private function scholarship(string $slug, array $overrides = []): Scholarship
    {
        return Scholarship::query()->create(array_merge([
            'title' => 'Beasiswa ' . $slug, 'slug' => $slug, 'provider_name' => 'Test',
            'education_levels' => ['S1'], 'location_scope' => 'indonesia',
            'funding_type' => 'fully_funded', 'source_url' => 'https://example.org/source',
            'verification_status' => 'verified', 'publication_status' => 'published',
            'published_at' => '2026-11-22 08:00:00',
        ], $overrides));
    }

    private function article(string $slug, array $overrides = []): Article
    {
        return Article::query()->create(array_merge([
            'title' => 'Artikel ' . $slug, 'slug' => $slug, 'category' => 'Panduan',
            'content' => 'Only public summary fields should be returned.',
            'publication_status' => 'published', 'published_at' => '2026-11-23 08:00:00',
        ], $overrides));
    }

    private function event(string $slug, array $overrides = []): Event
    {
        return Event::query()->create(array_merge([
            'title' => 'Event ' . $slug, 'slug' => $slug, 'organizer_name' => 'Test',
            'event_type' => 'webinar', 'delivery_mode' => 'online', 'timezone' => 'Asia/Jakarta',
            'starts_at' => '2027-01-01 08:00:00', 'source_url' => 'https://example.org/event',
            'publication_status' => 'published', 'published_at' => '2026-11-24 08:00:00',
        ], $overrides));
    }

    public function test_empty_summary_returns_zero_without_creating_content(): void
    {
        $this->actingAs($this->user())->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Mentora/Identity/RoleDashboard')
                ->where('verifierPublicContent', [
                    'total' => 0, 'counts' => ['scholarship' => 0, 'article' => 0, 'event' => 0], 'recent' => [],
                ])->where('verifierDashboard.access.review', true)->missing('guardianDashboard')->missing('editorPublicContent')->etc());
        foreach (['scholarships', 'articles', 'events'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_counts_match_public_catalogs_and_do_not_include_private_drafts(): void
    {
        $verifier = $this->user();
        $other = $this->user('editor');
        $this->scholarship('visible');
        $this->scholarship('unverified', ['verification_status' => 'pending']);
        $this->scholarship('draft', ['publication_status' => 'draft']);
        $this->article('visible', ['author_id' => $other->id]);
        $this->article('mine', ['author_id' => $verifier->id, 'publication_status' => 'draft']);
        $this->article('other-draft', ['author_id' => $other->id, 'publication_status' => 'draft']);
        $this->event('visible');
        $this->event('draft', ['publication_status' => 'draft']);

        $this->actingAs($verifier)->get('/verifier/dashboard?user_id=' . $other->id)->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifierPublicContent.total', 3)
                ->where('verifierPublicContent.counts', ['scholarship' => 1, 'article' => 1, 'event' => 1])
                ->has('verifierPublicContent.recent', 3)
                ->where('verifierPublicContent.recent.0.href', '/event/visible')
                ->where('verifierPublicContent.recent.1.href', '/artikel/visible')
                ->where('verifierPublicContent.recent.2.href', '/beasiswa/visible')
                ->missing('verifierPublicContent.recent.1.author_id')
                ->missing('verifierPublicContent.recent.1.content')
                ->missing('verifierPublicContent.recent.2.source_url')->etc());
        $this->get('/beasiswa')->assertInertia(fn (Assert $page) => $page->where('scholarships.total', 1)->etc());
        $this->get('/artikel')->assertInertia(fn (Assert $page) => $page->where('articles.total', 1)->etc());
        $this->get('/event')->assertInertia(fn (Assert $page) => $page->where('events.total', 1)->etc());
    }

    public function test_recent_is_globally_ordered_and_limited_even_for_event_schedules(): void
    {
        $this->scholarship('old', ['published_at' => '2026-11-01 08:00:00']);
        $this->article('null-date', ['published_at' => null]);
        foreach (range(1, 6) as $day) {
            $this->event('event-' . $day, [
                'published_at' => sprintf('2026-11-%02d 08:00:00', $day + 10),
                'starts_at' => sprintf('2027-01-%02d 08:00:00', 10 - $day),
            ]);
        }
        $this->article('newest', ['published_at' => '2026-11-30 08:00:00']);
        $this->actingAs($this->user())->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('verifierPublicContent.total', 9)
                ->has('verifierPublicContent.recent', 5)
                ->where('verifierPublicContent.recent.0.href', '/artikel/newest')
                ->where('verifierPublicContent.recent.1.href', '/event/event-6')
                ->where('verifierPublicContent.recent.4.href', '/event/event-3')->etc());
    }

    public function test_null_publication_date_is_last_and_ties_are_deterministic(): void
    {
        $this->article('no-date', ['published_at' => null]);
        $this->article('first');
        $this->article('second');
        $this->actingAs($this->user())->get('/verifier/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('verifierPublicContent.recent.0.href', '/artikel/second')
                ->where('verifierPublicContent.recent.1.href', '/artikel/first')
                ->where('verifierPublicContent.recent.2.href', '/artikel/no-date')
                ->where('verifierPublicContent.recent.2.publishedAt', null)->etc());
    }

    public function test_verifier_gate_and_other_role_payload_are_preserved(): void
    {
        $this->get('/verifier/dashboard')->assertRedirect(route('login'));
        $this->actingAs($this->user('verifier', false))->get('/verifier/dashboard')->assertRedirect(route('verification.notice'));
        $this->actingAs($this->user('editor'))->get('/verifier/dashboard')->assertForbidden();
        $this->get('/editor/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->missing('verifierPublicContent')->etc());
        $this->actingAs($this->user())->get('/verifier/dashboard')->assertOk();
        DB::table('role_permissions')->where('role_code', 'verifier')->where('permission_code', 'content.review')->delete();
        $this->get('/verifier/dashboard')->assertForbidden();
    }

    public function test_public_summary_does_not_grant_or_represent_verification_work(): void
    {
        $this->event('visible');
        $this->actingAs($this->user());
        DB::table('role_permissions')->where('role_code', 'verifier')->where('permission_code', 'profile.update')->delete();
        $this->get('/verifier/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('verifierDashboard.access.updateProfile', false)
            ->where('verifierPublicContent.counts.event', 1)
            ->where('verifierPublicContent.total', 1)
            ->missing('verificationQueue')->missing('verificationHistory')->missing('editorPublicContent')->etc());
    }
}
