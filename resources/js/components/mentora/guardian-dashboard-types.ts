export type GuardianEducationProfile = {
    education_level: string | null;
    study_program: string | null;
    institution_name: string | null;
    target_education_level: string | null;
    interest_area: string | null;
};

export type GuardianDashboardData = {
    connected_count: number;
    pending_count: number;
    can_request: boolean;
    members: {
        id: number;
        name: string;
        can_view_profile: boolean;
        can_view_progress: boolean;
        profile: GuardianEducationProfile | null;
    }[];
};
