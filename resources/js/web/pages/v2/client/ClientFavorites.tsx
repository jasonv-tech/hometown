import type { ReactElement } from 'react';
import { Heart } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';
import {
    FavoriteCard,
    RecentCard,
    useFavorites,
    type FavoriteEntry,
    type RecentContractor,
} from '@/web/components/favorites/FavoriteCards';

export default function ClientFavorites({ user, profileContext }: PortalPageProps): ReactElement {
    const { favorites, recent, add, remove } = useFavorites(
        usePageProps<FavoriteEntry[]>('favorites', []),
        usePageProps<RecentContractor[]>('recent-contractors', []),
    );

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-favorites"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="PROS"
            title="Favorite pros"
            subtitle="Pros you saved, so you can book them again."
        >
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                {favorites.length === 0 ? (
                    <EmptyState
                        icon={<Heart className="h-6 w-6" />}
                        title="No favorites yet"
                        description="Save a pro you’ve worked with and you’ll find them here next time."
                    />
                ) : (
                    <motion.div
                        className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                        variants={listStagger}
                        initial="hidden"
                        animate="visible"
                    >
                        {favorites.map((f) => (
                            <motion.div key={f.company.id} variants={listItem}>
                                <FavoriteCard f={f} onRemove={() => void remove(f.company.id)} />
                            </motion.div>
                        ))}
                    </motion.div>
                )}
                {recent.length > 0 ? (
                    <div className="mt-10">
                        <h2 className="mb-3 text-sm font-semibold tracking-wider text-muted-foreground uppercase">
                            People you've worked with
                        </h2>
                        <motion.div
                            className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3"
                            variants={listStagger}
                            initial="hidden"
                            animate="visible"
                        >
                            {recent.map((c) => (
                                <motion.div key={c.id} variants={listItem}>
                                    <RecentCard c={c} onAdd={() => void add(c)} />
                                </motion.div>
                            ))}
                        </motion.div>
                    </div>
                ) : null}
            </motion.div>
        </PageShell>
    );
}
