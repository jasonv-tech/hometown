import React, { useState } from 'react';
import { Puzzle } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Card } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { Button } from '@/components/ui/button';
import { iconOf } from '@/components/shared/pluginIcons';
import type { User } from '@/types/user';
import { PluginActions, PluginState } from './plugin-actions';
import type { PluginCard } from './store-types';

/** The add-ons that are on for the pro's business, each a click from off. */
export default function ContractorStoreInstalled({ user, plugins }: { user: User | null; plugins: PluginCard[] }): React.ReactElement {
    const [cards, setCards] = useState(plugins);

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-store-installed"
            title="Installed"
            subtitle="The add-ons that are on for your business."
            actions={
                <Button asChild variant="outline">
                    <a href="/portal/contractor/store">Open the store</a>
                </Button>
            }
        >
            {cards.length === 0 ? (
                <EmptyState
                    icon={<Puzzle className="h-6 w-6" aria-hidden="true" />}
                    title="Nothing is on yet"
                    description="Turn on an add-on in the store and it shows up here, on the web and in the app."
                    action={
                        <Button asChild>
                            <a href="/portal/contractor/store">Open the store</a>
                        </Button>
                    }
                />
            ) : (
                <Card className="divide-y divide-border">
                    {cards.map((card) => {
                        const Icon = iconOf(card.slug);
                        return (
                            <div key={card.slug} className="flex flex-wrap items-center gap-4 p-4 sm:p-5">
                                <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/20">
                                    <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <a href={`/portal/contractor/store/${card.slug}`} className="font-semibold hover:underline">
                                        {card.name}
                                    </a>
                                    <p className="truncate text-sm text-muted-foreground">{card.tagline}</p>
                                </div>
                                <PluginState card={card} />
                                <PluginActions
                                    card={card}
                                    onChanged={(installed) => {
                                        if (!installed) setCards((all) => all.filter((c) => c.slug !== card.slug));
                                    }}
                                />
                            </div>
                        );
                    })}
                </Card>
            )}
        </PageShell>
    );
}
