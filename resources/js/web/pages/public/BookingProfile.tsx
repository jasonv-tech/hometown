import type { ReactElement } from 'react';
import { useState } from 'react';
import { Shield } from 'lucide-react';
import { usePageProps } from '@/hooks/usePageProps';
import { GalleryCarousel } from '@/web/components/booking-profile/GalleryCarousel';
import {
    About,
    Contact,
    Hero,
    RequestBar,
    Reviews,
    Services,
    Video,
} from '@/web/components/booking-profile/ProfileSections';
import { QuoteRequestModal } from '@/web/components/booking-profile/QuoteRequestModal';
import type { CompanyData, ListingData, ReviewData } from '@/web/components/booking-profile/types';

/** Everything between the header and the request bar, each part only when the business has it. */
function ProfileBody({
    company,
    listings,
    reviews,
}: {
    company: CompanyData;
    listings: ListingData[];
    reviews: ReviewData[];
}): ReactElement {
    const gallery = company.gallery_urls ?? [];
    return (
        <div className="mx-auto max-w-4xl px-4 pb-32">
            {company.bio ? <About bio={company.bio} /> : null}
            {listings.length > 0 ? <Services listings={listings} /> : null}
            {gallery.length > 0 ? (
                <section className="border-b py-8">
                    <h2 className="mb-4 text-lg font-semibold">Our work</h2>
                    <GalleryCarousel images={gallery} />
                </section>
            ) : null}
            {company.youtube_url ? <Video url={company.youtube_url} /> : null}
            {reviews.length > 0 ? <Reviews reviews={reviews} /> : null}
            <Contact company={company} />
        </div>
    );
}

export default function BookingProfile(): ReactElement {
    const company = usePageProps<CompanyData>('company', {} as CompanyData);
    const listings = usePageProps<ListingData[]>('listings', []);
    const reviews = usePageProps<ReviewData[]>('reviews', []);

    const [showQuoteModal, setShowQuoteModal] = useState(false);

    const rating = company.average_rating ?? 0;
    const reviewCount = company.review_count ?? reviews.length;

    return (
        <div className="min-h-screen bg-background">
            <Hero company={company} rating={rating} reviewCount={reviewCount} />
            <ProfileBody company={company} listings={listings} reviews={reviews} />
            <RequestBar
                company={company}
                rating={rating}
                reviewCount={reviewCount}
                onRequest={() => {
                    setShowQuoteModal(true);
                }}
            />

            {/* Footer */}
            <div className="mb-20 border-t bg-muted/30 py-6 text-center">
                <div className="flex items-center justify-center gap-1.5 text-sm text-muted-foreground">
                    <Shield className="h-4 w-4" />
                    Powered by <span className="font-semibold text-foreground">Hometown Workforce</span>
                </div>
            </div>

            {/* Quote request modal */}
            {showQuoteModal ? (
                <QuoteRequestModal
                    companyName={company.name || 'this business'}
                    slug={company.slug}
                    onClose={() => {
                        setShowQuoteModal(false);
                    }}
                />
            ) : null}
        </div>
    );
}
