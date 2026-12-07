<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Article\Infrastructure\Models\Article;
use App\Modules\Event\Infrastructure\Models\Event;
use App\Modules\Scholarship\Infrastructure\Models\Scholarship;

/** Cross-module read projection of PUBLIC content only; no editorial or private fields. */
final class PublicContentSummaryReader
{
    private const RECENT_LIMIT = 5;

    /**
     * @return array{total:int,counts:array{scholarship:int,article:int,event:int},recent:list<array{type:string,title:string,href:string,publishedAt:?string}>}
     */
    public function read(): array
    {
        // Reuse the exact visibility scopes of the public catalogs.
        $sources = [
            'scholarship' => [Scholarship::query()->publiclyVisible(), '/beasiswa/'],
            'article' => [Article::query()->published(), '/artikel/'],
            'event' => [Event::query()->published(), '/event/'],
        ];

        $counts = [];
        $recent = [];
        foreach ($sources as $type => [$query, $prefix]) {
            $counts[$type] = (int) (clone $query)->count();
            $rows = (clone $query)
                ->select(['id', 'title', 'slug', 'published_at'])
                ->orderByRaw('CASE WHEN published_at IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(self::RECENT_LIMIT)
                ->get();

            foreach ($rows as $row) {
                $recent[] = [
                    'id' => (int) $row->id,
                    'type' => $type,
                    'title' => (string) $row->title,
                    'href' => $prefix . rawurlencode((string) $row->slug),
                    'publishedAt' => $row->published_at?->toISOString(),
                ];
            }
        }

        // ISO UTC strings sort chronologically. Nulls are last. Tie-breaks are stable.
        usort($recent, static fn (array $a, array $b): int =>
            strcmp($b['publishedAt'] ?? '', $a['publishedAt'] ?? '')
            ?: strcmp($a['type'], $b['type'])
            ?: ($b['id'] <=> $a['id'])
        );

        $recent = array_map(static function (array $item): array {
            unset($item['id']);
            return $item;
        }, array_slice($recent, 0, self::RECENT_LIMIT));

        return ['total' => array_sum($counts), 'counts' => $counts, 'recent' => $recent];
    }
}
