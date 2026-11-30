export interface MyReview {
    id: string;
    stars: number;
    comment: string | null;
    created_at: string;
    company: { id: number; name: string; logo_url: string | null } | null;
    /** The one review of this business others see; false for a later job's rating, which stays with that job. */
    on_the_pros_page: boolean;
    service_title?: string | null;
}

export interface Pending {
    appointment_id: number;
    service_title: string | null;
    completed_at: string;
    company: { id: number; name: string; logo_url: string | null } | null;
    /** False when they reviewed this business before: this rating stays with the job. */
    goes_public: boolean;
}

export interface Stats {
    left: number;
    pending: number;
    avg_given: number | null;
}
