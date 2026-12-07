export type EditorDashboardData = {
    draftAccess: { scholarship: boolean; article: boolean; event: boolean };
};

export type EditorContentType = 'scholarship' | 'article' | 'event';

export type EditorPublicContentSummary = {
    total: number;
    counts: Record<EditorContentType, number>;
    recent: Array<{
        type: EditorContentType;
        title: string;
        href: string;
        publishedAt: string | null;
    }>;
};
