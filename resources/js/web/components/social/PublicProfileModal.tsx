import { useEffect, useState, type ReactElement } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Loader2, MapPin, Briefcase, Users } from 'lucide-react';
import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';

interface PublicProfile {
    id: number;
    display_name: string;
    first_name?: string;
    last_name?: string;
    profile_picture?: string | null;
    is_contractor: boolean;
    extras?: {
        headline?: string | null;
        bio_long?: string | null;
        location_label?: string | null;
        years_experience?: number | null;
        available_for_collab?: boolean;
    } | null;
    counts: { followers: number; following: number; pinned_projects: number };
    is_following: boolean;
    is_self: boolean;
}

interface FeedPost {
    id: number;
    body: string | null;
    published_at: string | null;
}

interface Props {
    userId: number | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}

const get = (url: string, signal: AbortSignal): Promise<Response> =>
    fetch(url, {
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        credentials: 'same-origin',
        signal,
    });

/** The profile and its latest posts, loaded once for this person; a closed or changed modal stops both. */
function useProfile(userId: number) {
    const [profile, setProfile] = useState<PublicProfile | null>(null);
    const [posts, setPosts] = useState<FeedPost[]>([]);
    const [loading, setLoading] = useState(true);
    useEffect(() => {
        const abort = new AbortController();
        const load = async (): Promise<void> => {
            try {
                const res = await get(`/api/social/users/${String(userId)}/profile`, abort.signal);
                if (res.ok) setProfile(await readJson<PublicProfile>(res));
            } catch {
                // Unavailable: the modal says so.
            } finally {
                if (!abort.signal.aborted) setLoading(false);
            }
        };
        const loadPosts = async (): Promise<void> => {
            try {
                const res = await get(`/api/social/users/${String(userId)}/posts?limit=5`, abort.signal);
                if (res.ok) setPosts((await readJson<{ data?: FeedPost[] }>(res)).data ?? []);
            } catch {
                // No posts shown.
            }
        };
        void load();
        void loadPosts();
        return () => {
            abort.abort();
        };
    }, [userId]);
    return { profile, setProfile, posts, loading };
}

/** Follows or unfollows at once, and puts it back if the server refuses. */
function useFollow(profile: PublicProfile, setProfile: (p: PublicProfile) => void) {
    const [following, setFollowing] = useState(profile.is_following);
    const toggle = async (): Promise<void> => {
        const was = following;
        setFollowing(!was);
        setProfile({ ...profile, counts: { ...profile.counts, followers: profile.counts.followers + (was ? -1 : 1) } });
        try {
            await fetch(`/api/social/users/${String(profile.id)}/follow`, {
                method: was ? 'DELETE' : 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                credentials: 'same-origin',
            });
        } catch {
            setFollowing(was);
        }
    };
    return { following, toggle };
}

const initialsOf = (name: string): string =>
    name
        .split(/\s+/)
        .map((s) => s.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase() || '?';

function Header({ profile }: { profile: PublicProfile }): ReactElement {
    const initials = initialsOf(profile.display_name);
    return (
        <div className="flex flex-col items-center text-center">
            <Avatar className="h-20 w-20">
                {profile.profile_picture ? (
                    <AvatarImage src={profile.profile_picture} alt={profile.display_name} />
                ) : null}
                <AvatarFallback>{initials}</AvatarFallback>
            </Avatar>
            <h3 className="mt-3 text-lg font-semibold">{profile.display_name}</h3>
            {profile.extras?.headline ? (
                <p className="text-sm text-muted-foreground">{profile.extras.headline}</p>
            ) : null}
            {profile.is_contractor ? (
                <Badge className="mt-2" variant="secondary">
                    Contractor
                </Badge>
            ) : null}
        </div>
    );
}

function Facts({ profile }: { profile: PublicProfile }): ReactElement {
    return (
        <div className="flex flex-wrap gap-3 text-xs text-muted-foreground">
            {profile.extras?.location_label ? (
                <span className="inline-flex items-center gap-1">
                    <MapPin className="h-3 w-3" /> {profile.extras.location_label}
                </span>
            ) : null}
            {profile.extras?.years_experience ? (
                <span className="inline-flex items-center gap-1">
                    <Briefcase className="h-3 w-3" /> {profile.extras.years_experience}y exp
                </span>
            ) : null}
            {profile.extras?.available_for_collab ? (
                <span className="inline-flex items-center gap-1 text-emerald-700">
                    <Users className="h-3 w-3" /> Available for collab
                </span>
            ) : null}
        </div>
    );
}

function RecentPosts({ posts }: { posts: FeedPost[] }): ReactElement {
    return (
        <div className="space-y-2 border-t pt-3">
            <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Recent posts</p>
            {posts.slice(0, 3).map((p) => (
                <div key={p.id} className="rounded-lg border bg-muted/30 p-2 text-sm">
                    <p className="line-clamp-2">{p.body}</p>
                </div>
            ))}
        </div>
    );
}

function Loaded({
    profile,
    setProfile,
    posts,
}: {
    profile: PublicProfile;
    setProfile: (p: PublicProfile) => void;
    posts: FeedPost[];
}): ReactElement {
    const { following, toggle } = useFollow(profile, setProfile);
    return (
        <div className="space-y-4">
            <Header profile={profile} />
            <div className="grid grid-cols-3 gap-2 text-center">
                <Stat label="Followers" value={profile.counts.followers} />
                <Stat label="Following" value={profile.counts.following} />
                <Stat label="Projects" value={profile.counts.pinned_projects} />
            </div>
            {profile.extras?.bio_long ? (
                <p className="text-sm whitespace-pre-wrap text-foreground">{profile.extras.bio_long}</p>
            ) : null}
            <Facts profile={profile} />
            {profile.is_self ? null : (
                <div className="flex gap-2">
                    <Button
                        onClick={() => void toggle()}
                        variant={following ? 'outline' : 'default'}
                        className="flex-1"
                    >
                        {following ? 'Following' : 'Follow'}
                    </Button>
                    <Button variant="outline" className="flex-1" asChild>
                        <a href={`/portal/u/${String(profile.id)}`}>View profile</a>
                    </Button>
                </div>
            )}
            {posts.length > 0 ? <RecentPosts posts={posts} /> : null}
        </div>
    );
}

/** Mounted fresh for each person the modal opens on. */
function ProfileBody({ userId }: { userId: number }): ReactElement {
    const { profile, setProfile, posts, loading } = useProfile(userId);
    if (loading) {
        return (
            <div className="flex items-center justify-center py-12">
                <Loader2 className="h-6 w-6 animate-spin text-muted-foreground" />
            </div>
        );
    }
    if (!profile) return <p className="py-6 text-center text-sm text-muted-foreground">Profile unavailable.</p>;
    return <Loaded profile={profile} setProfile={setProfile} posts={posts} />;
}

export function PublicProfileModal({ userId, open, onOpenChange }: Props): ReactElement {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle className="sr-only">Profile</DialogTitle>
                </DialogHeader>
                {open && userId ? <ProfileBody key={userId} userId={userId} /> : null}
            </DialogContent>
        </Dialog>
    );
}

function Stat({ label, value }: { label: string; value: number }): ReactElement {
    return (
        <div className="rounded-lg border bg-muted/30 py-2">
            <div className="text-base font-semibold">{value}</div>
            <div className="text-[10px] tracking-wide text-muted-foreground uppercase">{label}</div>
        </div>
    );
}
