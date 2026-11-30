import type { ReactElement } from 'react';
import { useState } from 'react';
import { Facebook, Instagram, Mail, MapPin, Phone, Play, Send, Youtube } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { formatPhone } from '@/lib/formatters';
import { StarRating } from './StarRating';
import type { CompanyData, ListingData, ReviewData } from './types';

interface Rated {
    company: CompanyData;
    rating: number;
    reviewCount: number;
}

export function Hero({ company, rating, reviewCount }: Rated): ReactElement {
    return (
        <section className="relative bg-background">
            <div className="mx-auto max-w-4xl px-4 py-12 sm:py-16">
                <div className="flex items-start gap-5">
                    {company.logo_url ? (
                        <img
                            src={company.logo_url}
                            alt={company.name}
                            className="h-20 w-20 flex-shrink-0 rounded-2xl object-cover shadow-lg ring-2 ring-background"
                        />
                    ) : (
                        <div className="flex h-20 w-20 flex-shrink-0 items-center justify-center rounded-2xl bg-muted text-3xl font-bold text-foreground shadow-lg">
                            {(company.name || 'B').charAt(0).toUpperCase()}
                        </div>
                    )}
                    <div className="min-w-0 flex-1">
                        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                            {company.name || 'Business Profile'}
                        </h1>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            {rating > 0 ? (
                                <div className="flex items-center gap-1.5">
                                    <StarRating rating={rating} />
                                    <span className="text-sm font-medium">{rating.toFixed(1)}</span>
                                    <span className="text-sm text-muted-foreground">
                                        ({reviewCount} {reviewCount === 1 ? 'review' : 'reviews'})
                                    </span>
                                </div>
                            ) : null}
                            {company.google ? (
                                <span className="text-sm text-muted-foreground">
                                    Google {company.google.rating.toFixed(1)} ★ ({company.google.total.toLocaleString()}{' '}
                                    {company.google.total === 1 ? 'review' : 'reviews'})
                                </span>
                            ) : null}
                            {company.service_area ? (
                                <div className="flex items-center gap-1 text-sm text-muted-foreground">
                                    <MapPin className="h-3.5 w-3.5" />
                                    {company.service_area}
                                </div>
                            ) : null}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

export function About({ bio }: { bio: string }): ReactElement {
    return (
        <section className="border-b py-8">
            <h2 className="mb-3 text-lg font-semibold">About</h2>
            <p className="leading-relaxed whitespace-pre-line text-muted-foreground">{bio}</p>
        </section>
    );
}

export function Services({ listings }: { listings: ListingData[] }): ReactElement {
    return (
        <section className="border-b py-8">
            <h2 className="mb-4 text-lg font-semibold">Services</h2>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {listings.map((listing) => (
                    <Card key={listing.id} className="transition-shadow hover:shadow-md">
                        <CardContent className="p-4">
                            <p className="text-sm font-medium">{listing.title}</p>
                            {listing.description ? (
                                <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">{listing.description}</p>
                            ) : null}
                            {listing.price_cents != null && listing.price_cents > 0 ? (
                                <p className="mt-2 text-sm font-semibold text-foreground tabular-nums">
                                    From $
                                    {(listing.price_cents / 100).toLocaleString('en-US', {
                                        maximumFractionDigits: 0,
                                    })}
                                </p>
                            ) : null}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </section>
    );
}

/** The video loads only when asked for, so the page stays light. */
export function Video({ url }: { url: string }): ReactElement {
    const [playing, setPlaying] = useState(false);
    return (
        <section className="border-b py-8">
            <h2 className="mb-4 text-lg font-semibold">Video</h2>
            <div className="relative aspect-video overflow-hidden rounded-xl bg-muted">
                {!playing ? (
                    <button
                        className="absolute inset-0 flex flex-col items-center justify-center gap-2 transition-colors hover:bg-muted/80"
                        onClick={() => {
                            setPlaying(true);
                        }}
                    >
                        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-red-600 shadow-lg">
                            <Play className="ml-1 h-7 w-7 text-white" />
                        </div>
                        <span className="text-sm text-muted-foreground">Click to play video</span>
                    </button>
                ) : (
                    <iframe
                        src={url.replace('watch?v=', 'embed/')}
                        className="absolute inset-0 h-full w-full"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowFullScreen
                        title="Business video"
                    />
                )}
            </div>
        </section>
    );
}

export function Reviews({ reviews }: { reviews: ReviewData[] }): ReactElement {
    return (
        <section className="border-b py-8">
            <h2 className="mb-4 text-lg font-semibold">Reviews</h2>
            <div className="space-y-4">
                {reviews.slice(0, 3).map((review) => (
                    <Card key={review.id}>
                        <CardContent className="p-4">
                            <div className="mb-2 flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-muted text-sm font-semibold text-foreground">
                                        {review.reviewer_name.charAt(0).toUpperCase()}
                                    </div>
                                    <div>
                                        <p className="text-sm font-medium">{review.reviewer_name}</p>
                                        <StarRating rating={review.rating} size="sm" />
                                    </div>
                                </div>
                                <time className="text-xs text-muted-foreground">
                                    {new Date(review.created_at).toLocaleDateString('en-US', {
                                        month: 'short',
                                        day: 'numeric',
                                        year: 'numeric',
                                    })}
                                </time>
                            </div>
                            {review.comment ? (
                                <p className="text-sm leading-relaxed text-muted-foreground">{review.comment}</p>
                            ) : null}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </section>
    );
}

export function Contact({ company }: { company: CompanyData }): ReactElement {
    return (
        <section className="py-8">
            <h2 className="mb-4 text-lg font-semibold">Contact</h2>
            <div className="flex flex-wrap gap-4">
                {company.phone ? (
                    <a
                        href={`tel:${company.phone}`}
                        className="inline-flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-colors hover:bg-muted/50"
                    >
                        <Phone className="h-4 w-4 text-foreground" />
                        {formatPhone(company.phone)}
                    </a>
                ) : null}
                {company.email ? (
                    <a
                        href={`mailto:${company.email}`}
                        className="inline-flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-colors hover:bg-muted/50"
                    >
                        <Mail className="h-4 w-4 text-foreground" />
                        {company.email}
                    </a>
                ) : null}
            </div>

            {/* Social icons */}
            {company.facebook_url || company.instagram_url || company.youtube_url ? (
                <div className="mt-4 flex gap-3">
                    {company.facebook_url ? (
                        <a
                            href={company.facebook_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex h-10 w-10 items-center justify-center rounded-full border transition-colors hover:bg-blue-50 dark:hover:bg-blue-950"
                        >
                            <Facebook className="h-5 w-5 text-blue-600" />
                        </a>
                    ) : null}
                    {company.instagram_url ? (
                        <a
                            href={company.instagram_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex h-10 w-10 items-center justify-center rounded-full border transition-colors hover:bg-pink-50 dark:hover:bg-pink-950"
                        >
                            <Instagram className="h-5 w-5 text-pink-600" />
                        </a>
                    ) : null}
                    {company.youtube_url ? (
                        <a
                            href={company.youtube_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex h-10 w-10 items-center justify-center rounded-full border transition-colors hover:bg-red-50 dark:hover:bg-red-950"
                        >
                            <Youtube className="h-5 w-5 text-red-600" />
                        </a>
                    ) : null}
                </div>
            ) : null}
        </section>
    );
}

export function RequestBar({
    company,
    rating,
    reviewCount,
    onRequest,
}: Rated & { onRequest: () => void }): ReactElement {
    return (
        <div className="fixed right-0 bottom-0 left-0 z-40 border-t bg-background p-4">
            <div className="mx-auto flex max-w-4xl items-center justify-between gap-4">
                <div className="hidden min-w-0 sm:block">
                    <p className="truncate text-sm font-medium">{company.name}</p>
                    {rating > 0 ? (
                        <div className="mt-0.5 flex items-center gap-1">
                            <StarRating rating={rating} size="sm" />
                            <span className="text-xs text-muted-foreground">({reviewCount})</span>
                        </div>
                    ) : null}
                </div>
                <Button
                    size="lg"
                    className="flex-shrink-0 gap-2"
                    onClick={() => {
                        onRequest();
                    }}
                >
                    <Send className="h-4 w-4" />
                    Request a quote
                </Button>
            </div>
        </div>
    );
}
