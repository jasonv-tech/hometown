import type { ReactElement } from 'react';
import { Facebook, Instagram, Link2, Youtube } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatPhone } from '@/lib/formatters';
import type { CompanyProfile } from './types';

function PreviewContact({ profile }: { profile: CompanyProfile }): ReactElement {
    return (
        <div className="border-b px-6 py-4">
            <p className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">Contact</p>
            <p className="text-sm">
                {profile.phone ? (
                    formatPhone(profile.phone)
                ) : (
                    <span className="text-muted-foreground">No phone listed</span>
                )}
            </p>
            <p className="text-sm">{profile.email || <span className="text-muted-foreground">No email listed</span>}</p>
        </div>
    );
}

function PreviewSocial({ profile }: { profile: CompanyProfile }): ReactElement {
    return (
        <div className="flex gap-3 px-6 py-4">
            {profile.facebook_url ? <Facebook className="h-5 w-5 text-muted-foreground" /> : null}
            {profile.instagram_url ? <Instagram className="h-5 w-5 text-muted-foreground" /> : null}
            {profile.youtube_url ? <Youtube className="h-5 w-5 text-muted-foreground" /> : null}
            {!profile.facebook_url && !profile.instagram_url && !profile.youtube_url ? (
                <p className="text-xs text-muted-foreground">No social links added</p>
            ) : null}
        </div>
    );
}

export function LivePreview({ profile }: { profile: CompanyProfile }): ReactElement {
    return (
        <div className="overflow-hidden rounded-xl border bg-background shadow-sm">
            {/* Header */}
            <div className="bg-muted p-6">
                <div className="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-muted text-2xl font-bold text-foreground">
                    {profile.name.charAt(0).toUpperCase() || 'B'}
                </div>
                <h3 className="text-xl font-bold">{profile.name || 'Your business name'}</h3>
                {profile.slug ? (
                    <p className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
                        <Link2 className="h-3 w-3" />
                        {window.location.host}/b/{profile.slug}
                    </p>
                ) : null}
            </div>

            {/* Bio */}
            <div className="border-b px-6 py-4">
                <p className="text-sm text-muted-foreground">
                    {profile.bio || 'Your business description will appear here...'}
                </p>
            </div>

            {/* Services */}
            {profile.services.length > 0 ? (
                <div className="border-b px-6 py-4">
                    <p className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">Services</p>
                    <div className="flex flex-wrap gap-1.5">
                        {profile.services.map((s) => (
                            <Badge key={s} variant="secondary" className="text-xs">
                                {s}
                            </Badge>
                        ))}
                    </div>
                </div>
            ) : null}

            <PreviewContact profile={profile} />

            {/* Only real photos: three empty squares made the profile look unfinished. */}
            {profile.gallery_urls.length > 0 ? (
                <div className="border-b px-6 py-4">
                    <p className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">Gallery</p>
                    <div className="grid grid-cols-3 gap-2">
                        {profile.gallery_urls.slice(0, 3).map((url) => (
                            <img key={url} src={url} alt="" className="aspect-square w-full rounded-lg object-cover" />
                        ))}
                    </div>
                </div>
            ) : null}

            <PreviewSocial profile={profile} />

            {/* CTA */}
            <div className="bg-muted/30 px-6 py-4">
                <Button className="w-full" size="sm">
                    Request a quote
                </Button>
            </div>
        </div>
    );
}
