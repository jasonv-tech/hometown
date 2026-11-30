import type { ReactElement } from 'react';
import { Facebook, Instagram, Youtube } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { SlugInput } from './SlugInput';
import { TagInput } from './TagInput';
import type { CompanyProfile } from './types';

export type Update = <K extends keyof CompanyProfile>(key: K, value: CompanyProfile[K]) => void;

interface CardProps {
    profile: CompanyProfile;
    update: Update;
}

const bioMax = 500;

export function BusinessCard({ profile, update }: CardProps): ReactElement {
    const bioLength = profile.bio.length;
    return (
        <Card>
            <CardHeader className="pb-3">
                <CardTitle className="text-base">Business information</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <div>
                    <Label htmlFor="biz-name">Business name</Label>
                    <Input
                        id="biz-name"
                        value={profile.name}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('name', e.target.value);
                        }}
                    />
                </div>

                <SlugInput
                    value={profile.slug}
                    onChange={(v) => {
                        update('slug', v);
                    }}
                />

                <div>
                    <div className="flex items-center justify-between">
                        <Label htmlFor="bio">Bio</Label>
                        <span
                            className={cn('text-xs', bioLength > bioMax ? 'text-destructive' : 'text-muted-foreground')}
                        >
                            {bioLength}/{bioMax}
                        </span>
                    </div>
                    <Textarea
                        id="bio"
                        value={profile.bio}
                        rows={4}
                        maxLength={bioMax}
                        className="mt-1.5"
                        placeholder="Tell customers about your business, experience, and what makes you different…"
                        onChange={(e) => {
                            update('bio', e.target.value);
                        }}
                    />
                </div>

                <div>
                    <Label>Services offered</Label>
                    <div className="mt-1.5">
                        <TagInput
                            tags={profile.services}
                            onChange={(tags) => {
                                update('services', tags);
                            }}
                            placeholder="Type a service and press Enter…"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}

export function ContactCard({ profile, update }: CardProps): ReactElement {
    return (
        <Card>
            <CardHeader className="pb-3">
                <CardTitle className="text-base">How customers reach you</CardTitle>
                <p className="text-sm text-muted-foreground">
                    Shown on your public page. Use your business line and inbox.
                </p>
            </CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
                <div>
                    <Label htmlFor="pp-phone">Business phone</Label>
                    <Input
                        id="pp-phone"
                        type="tel"
                        value={profile.phone}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('phone', e.target.value);
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="pp-email">Business email</Label>
                    <Input
                        id="pp-email"
                        type="email"
                        value={profile.email}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('email', e.target.value);
                        }}
                    />
                </div>
            </CardContent>
        </Card>
    );
}

export function SocialCard({ profile, update }: CardProps): ReactElement {
    return (
        <Card>
            <CardHeader className="pb-3">
                <CardTitle className="text-base">Social links</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <div>
                    <Label htmlFor="fb-url" className="flex items-center gap-1.5">
                        <Facebook className="h-4 w-4 text-info-ink" />
                        Facebook
                    </Label>
                    <Input
                        id="fb-url"
                        type="url"
                        placeholder="https://facebook.com/yourbusiness"
                        value={profile.facebook_url}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('facebook_url', e.target.value);
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="ig-url" className="flex items-center gap-1.5">
                        <Instagram className="h-4 w-4 text-danger-ink" />
                        Instagram
                    </Label>
                    <Input
                        id="ig-url"
                        type="url"
                        placeholder="https://instagram.com/yourbusiness"
                        value={profile.instagram_url}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('instagram_url', e.target.value);
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="yt-url" className="flex items-center gap-1.5">
                        <Youtube className="h-4 w-4 text-danger-ink" />
                        YouTube
                    </Label>
                    <Input
                        id="yt-url"
                        type="url"
                        placeholder="https://youtube.com/@yourbusiness"
                        value={profile.youtube_url}
                        className="mt-1.5"
                        onChange={(e) => {
                            update('youtube_url', e.target.value);
                        }}
                    />
                </div>
            </CardContent>
        </Card>
    );
}
