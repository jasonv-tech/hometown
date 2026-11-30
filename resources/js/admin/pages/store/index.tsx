import * as React from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Card } from '@/admin/ui/card';
import { CreditForm, EntitlementForm, TranslationForm } from '@/admin/features/store/grant-forms';
import { PluginRow } from '@/admin/features/store/plugin-row';
import type { AdminPlugin } from '@/admin/features/store/types';

/** The store from the team's side: each plugin's state and price, and the grants the team makes by hand. */
export default function StoreIndex({ plugins }: { plugins: AdminPlugin[] }): React.ReactElement {
    return (
        <Shell title="Store" subtitle="Plugins, their prices and store ids, and what the team grants by hand.">
            <Head title="Store · Admin" />
            <div className="space-y-6">
                <Card>
                    <ul className="divide-y divide-[hsl(var(--v2-border))]">
                        {plugins.map((plugin) => (
                            <PluginRow key={plugin.id} plugin={plugin} />
                        ))}
                    </ul>
                </Card>
                <div className="grid gap-6 lg:grid-cols-3">
                    <EntitlementForm />
                    <CreditForm />
                    <TranslationForm />
                </div>
            </div>
        </Shell>
    );
}
