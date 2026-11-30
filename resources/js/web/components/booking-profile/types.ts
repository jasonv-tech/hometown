export interface CompanyData {
    id: number;
    name: string;
    slug: string;
    bio: string | null;
    phone: string | null;
    email: string | null;
    logo_url: string | null;
    service_area: string | null;
    facebook_url: string | null;
    instagram_url: string | null;
    youtube_url: string | null;
    gallery_urls?: string[];
    average_rating: number | null;
    review_count?: number;
    /** The connected Google profile's own rating, never mixed with Hometown's. */
    google?: { rating: number; total: number } | null;
}

export interface ListingData {
    id: number;
    title: string;
    description: string | null;
    price_cents: number | null;
}

export interface ReviewData {
    id: number;
    rating: number;
    comment: string | null;
    reviewer_name: string;
    created_at: string;
}

export interface QuoteRequestForm {
    name: string;
    email: string;
    phone: string;
    service: string;
    description: string;
}
