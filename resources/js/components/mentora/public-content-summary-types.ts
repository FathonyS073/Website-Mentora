export type PublicContentType = 'scholarship' | 'article' | 'event';

export type PublicContentSummary = {
    total: number;
    counts: Record<PublicContentType, number>;
    recent: Array<{
        type: PublicContentType;
        title: string;
        href: string;
        publishedAt: string | null;
    }>;
};
