import type { ReactElement } from 'react';
import { Search } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

interface TabsAndSearchProps<T extends string> {
    tabs: readonly (readonly [T, string])[];
    tab: T;
    onTab: (tab: T) => void;
    query: string;
    onQuery: (query: string) => void;
    placeholder: string;
}

/** Over a customer's list: tabs by status on the left, a search box on the right. */
export function TabsAndSearch<T extends string>({
    tabs,
    tab,
    onTab,
    query,
    onQuery,
    placeholder,
}: TabsAndSearchProps<T>): ReactElement {
    return (
        <div className="mt-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <Tabs
                value={tab}
                onValueChange={(v) => {
                    const picked = tabs.find(([value]) => value === v);
                    if (picked) onTab(picked[0]);
                }}
            >
                <TabsList>
                    {tabs.map(([value, label]) => (
                        <TabsTrigger key={value} value={value}>
                            {label}
                        </TabsTrigger>
                    ))}
                </TabsList>
            </Tabs>
            <div className="relative md:w-72">
                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    placeholder={placeholder}
                    className="pl-9"
                    value={query}
                    onChange={(e) => {
                        onQuery(e.target.value);
                    }}
                />
            </div>
        </div>
    );
}
