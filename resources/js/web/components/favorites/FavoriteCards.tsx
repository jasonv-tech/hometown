import type { ReactElement } from 'react';
import { useState } from 'react';
import { Heart, HeartOff, Plus } from 'lucide-react';
import { toast } from 'sonner';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { api } from '@/lib/api';
import { formatDate } from '@/lib/formatters';

export interface FavoriteEntry {
    id: number;
    company: {
        id: number;
        name: string;
        logo_url: string | null;
        brand_color: string | null;
        primary_specialty: string | null;
    };
    jobs_done: number;
    saved_at: string;
}

export interface RecentContractor {
    id: number;
    name: string;
    logo_url: string | null;
    primary_specialty: string | null;
    is_favorite: boolean;
}

export function FavoriteCard({ f, onRemove }: { f: FavoriteEntry; onRemove: () => void }): ReactElement {
    return (
        <Card className="group shadow-sm transition-shadow hover:shadow-md">
            <CardContent className="flex items-start gap-3">
                <CompanyBadge name={f.company.name} logoUrl={f.company.logo_url} size="lg" />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-semibold text-foreground">{f.company.name}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {f.company.primary_specialty ?? 'Local pro'}
                    </p>
                    <p className="mt-1 text-[11px] text-muted-foreground">
                        {f.jobs_done} {f.jobs_done === 1 ? 'job' : 'jobs'} · saved {formatDate(f.saved_at)}
                    </p>
                </div>
                <button
                    type="button"
                    aria-label="Remove from favorites"
                    onClick={onRemove}
                    className="text-muted-foreground transition-opacity hover:text-danger-ink focus-visible:opacity-100 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100"
                >
                    <HeartOff className="h-4 w-4" />
                </button>
            </CardContent>
        </Card>
    );
}

export function RecentCard({ c, onAdd }: { c: RecentContractor; onAdd: () => void }): ReactElement {
    return (
        <Card className="shadow-sm transition-shadow hover:shadow-md">
            <CardContent className="flex items-center gap-3">
                <CompanyBadge name={c.name} logoUrl={c.logo_url} size="lg" />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-semibold text-foreground">{c.name}</p>
                    <p className="truncate text-xs text-muted-foreground">{c.primary_specialty ?? 'Local pro'}</p>
                </div>
                <Button
                    size="sm"
                    variant={c.is_favorite ? 'secondary' : 'outline'}
                    className="gap-1"
                    disabled={c.is_favorite}
                    onClick={onAdd}
                >
                    {c.is_favorite ? <Heart className="h-3.5 w-3.5 fill-current" /> : <Plus className="h-3.5 w-3.5" />}
                    {c.is_favorite ? 'Saved' : 'Save'}
                </Button>
            </CardContent>
        </Card>
    );
}

const saved = (company: RecentContractor): FavoriteEntry => ({
    id: Date.now(),
    company: {
        id: company.id,
        name: company.name,
        logo_url: company.logo_url,
        brand_color: null,
        primary_specialty: company.primary_specialty,
    },
    jobs_done: 0,
    saved_at: new Date().toISOString(),
});

export interface Favorites {
    favorites: FavoriteEntry[];
    recent: RecentContractor[];
    add: (company: RecentContractor) => Promise<void>;
    remove: (companyId: number) => Promise<void>;
}

/**
 * The saved pros and the ones worked with, changed on screen at once. When the server refuses, both lists go back
 * to what they were, so they never show something that was not saved.
 */
export function useFavorites(initialFavorites: FavoriteEntry[], initialRecent: RecentContractor[]): Favorites {
    const [favorites, setFavorites] = useState(initialFavorites);
    const [recent, setRecent] = useState(initialRecent);
    const mark = (companyId: number, on: boolean): void => {
        setRecent((prev) => prev.map((c) => (c.id === companyId ? { ...c, is_favorite: on } : c)));
    };

    const remove = async (companyId: number): Promise<void> => {
        const before = favorites;
        setFavorites((prev) => prev.filter((f) => f.company.id !== companyId));
        mark(companyId, false);
        const res = await api.delete(`/portal/client/favorites/${String(companyId)}`);
        if (res.success) return;
        setFavorites(before);
        mark(companyId, true);
        toast.error('We couldn’t remove it. Try again.');
    };

    const add = async (company: RecentContractor): Promise<void> => {
        mark(company.id, true);
        setFavorites((prev) => [saved(company), ...prev]);
        const res = await api.post('/portal/client/favorites', { company_id: company.id });
        if (res.success) {
            toast.success('Saved to favorites');
            return;
        }
        mark(company.id, false);
        setFavorites((prev) => prev.filter((f) => f.company.id !== company.id));
        toast.error('We couldn’t save it. Try again.');
    };

    return { favorites, recent, add, remove };
}
