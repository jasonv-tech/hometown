import type { ReactElement } from 'react';
import * as React from 'react';
import { Command } from 'cmdk';
import { Search } from 'lucide-react';
import { router } from '@inertiajs/react';
import { Kbd } from '@/admin/ui/kbd';
import { navSections } from '@/admin/lib/nav';
import { api } from '@/admin/lib/api-client';

interface CommandAction {
    id: string;
    label: string;
    hint?: string;
    keywords?: string[];
    group?: string;
    perform: () => void | Promise<void>;
}

interface PaletteContextValue {
    open: boolean;
    setOpen: (open: boolean) => void;
    register: (action: CommandAction) => () => void;
}

const PaletteContext = React.createContext<PaletteContextValue | null>(null);

export function usePalette(): PaletteContextValue {
    const ctx = React.useContext(PaletteContext);
    if (!ctx) throw new Error('usePalette must be used inside CommandPaletteProvider');
    return ctx;
}

interface RemoteItem {
    id: string;
    label: string;
    hint?: string;
    group: string;
    href: string;
}
interface RemoteGroup {
    group: string;
    items: RemoteItem[];
}

const GROUP_CLASS =
    '[&_[cmdk-group-heading]]:px-2 [&_[cmdk-group-heading]]:pt-3 [&_[cmdk-group-heading]]:pb-1 [&_[cmdk-group-heading]]:text-xs [&_[cmdk-group-heading]]:font-medium [&_[cmdk-group-heading]]:tracking-wide [&_[cmdk-group-heading]]:text-[hsl(var(--v2-fg-subtle))] [&_[cmdk-group-heading]]:uppercase';
const ITEM_CLASS =
    'flex cursor-pointer items-center justify-between gap-2 rounded-[var(--v2-radius-md)] px-2 py-2 text-sm text-[hsl(var(--v2-fg))] aria-selected:bg-[hsl(var(--v2-primary-soft))] aria-selected:text-[hsl(var(--v2-fg))]';

const NAV_ACTIONS: CommandAction[] = navSections.flatMap((section) =>
    section.items.map((item) => ({
        id: `nav:${item.href}`,
        label: `Go to ${item.label}`,
        group: 'Navigation',
        keywords: [item.label, section.label],
        perform: () => {
            router.visit(item.href);
        },
    })),
);

/** The server's matches for what is typed, once it is two letters or more. */
function useRemoteSearch(search: string): RemoteGroup[] {
    const [found, setFound] = React.useState<{ q: string; groups: RemoteGroup[] }>({ q: '', groups: [] });
    const q = search.trim();
    React.useEffect(() => {
        if (q.length < 2) return undefined;
        const controller = new AbortController();
        const t = setTimeout(() => {
            void (async () => {
                try {
                    const { data } = await api.get<{ groups: RemoteGroup[] }>('/dashboard/v2/api/search', {
                        params: { q, limit: 5 },
                        signal: controller.signal,
                    });
                    setFound({ q, groups: data.groups });
                } catch {
                    /* aborted or failed */
                }
            })();
        }, 250);
        return () => {
            controller.abort();
            clearTimeout(t);
        };
    }, [q]);
    // Matches for an older query, or for a query too short to search, are not shown.
    return q.length >= 2 && found.q === q ? found.groups : [];
}

/** Cmd+K or Ctrl+K opens and closes the palette. */
function useToggleShortcut(setOpen: React.Dispatch<React.SetStateAction<boolean>>): void {
    React.useEffect(() => {
        const handler = (e: KeyboardEvent): void => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen((v) => !v);
            }
        };
        window.addEventListener('keydown', handler);
        return () => {
            window.removeEventListener('keydown', handler);
        };
    }, [setOpen]);
}

function groupActions(actions: CommandAction[]): [string, CommandAction[]][] {
    const map = new Map<string, CommandAction[]>();
    for (const a of actions) {
        const key = a.group ?? 'Actions';
        map.set(key, [...(map.get(key) ?? []), a]);
    }
    return Array.from(map.entries());
}

function Entry({ label, hint }: { label: string; hint?: string | undefined }): ReactElement {
    return (
        <>
            <span>{label}</span>
            {hint ? <span className="text-xs text-[hsl(var(--v2-fg-subtle))]">{hint}</span> : null}
        </>
    );
}

function Palette({ actions, onClose }: { actions: CommandAction[]; onClose: () => void }): ReactElement {
    const [search, setSearch] = React.useState('');
    const remote = useRemoteSearch(search);
    const grouped = React.useMemo(() => groupActions(actions), [actions]);
    return (
        <div className="fixed inset-0 z-[var(--v2-z-command)] flex items-start justify-center pt-[18vh]">
            <button
                type="button"
                aria-label="Close"
                onClick={onClose}
                className="absolute inset-0 bg-[hsl(var(--v2-overlay)/.5)]"
            />
            <Command
                label="Command palette"
                className="relative w-full max-w-xl overflow-hidden rounded-[var(--v2-radius-xl)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] shadow-[var(--v2-shadow-lg)]"
            >
                <div className="flex items-center gap-3 border-b border-[hsl(var(--v2-border))] px-4">
                    <Search className="size-4 text-[hsl(var(--v2-fg-subtle))]" />
                    <Command.Input
                        value={search}
                        onValueChange={setSearch}
                        placeholder="Search users, appointments, listings…"
                        className="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-[hsl(var(--v2-fg-subtle))]"
                    />
                    <Kbd>Esc</Kbd>
                </div>
                <Command.List className="max-h-[340px] overflow-auto p-2">
                    <Command.Empty className="py-8 text-center text-sm text-[hsl(var(--v2-fg-muted))]">
                        No matches.
                    </Command.Empty>
                    {grouped.map(([group, items]) => (
                        <Command.Group key={group} heading={group} className={GROUP_CLASS}>
                            {items.map((action) => (
                                <Command.Item
                                    key={action.id}
                                    value={`${action.label} ${(action.keywords ?? []).join(' ')}`}
                                    onSelect={() => {
                                        onClose();
                                        void action.perform();
                                    }}
                                    className={ITEM_CLASS}
                                >
                                    <Entry label={action.label} hint={action.hint} />
                                </Command.Item>
                            ))}
                        </Command.Group>
                    ))}
                    {remote.map((g) => (
                        <Command.Group key={`remote-${g.group}`} heading={g.group} className={GROUP_CLASS}>
                            {g.items.map((item) => (
                                <Command.Item
                                    key={item.id}
                                    value={`${item.label} ${item.hint ?? ''}`}
                                    onSelect={() => {
                                        onClose();
                                        router.visit(item.href);
                                    }}
                                    className={ITEM_CLASS}
                                >
                                    <Entry label={item.label} hint={item.hint} />
                                </Command.Item>
                            ))}
                        </Command.Group>
                    ))}
                </Command.List>
            </Command>
        </div>
    );
}

export function CommandPaletteProvider({ children }: { children: React.ReactNode }): ReactElement {
    const [open, setOpen] = React.useState(false);
    const [extra, setExtra] = React.useState<CommandAction[]>([]);
    useToggleShortcut(setOpen);

    const register = React.useCallback((action: CommandAction) => {
        setExtra((current) => [...current.filter((a) => a.id !== action.id), action]);
        return () => {
            setExtra((current) => current.filter((a) => a.id !== action.id));
        };
    }, []);
    const value = React.useMemo(() => ({ open, setOpen, register }), [open, register]);
    const actions = React.useMemo(() => [...NAV_ACTIONS, ...extra], [extra]);

    return (
        <PaletteContext.Provider value={value}>
            {children}
            {open ? (
                <Palette
                    actions={actions}
                    onClose={() => {
                        setOpen(false);
                    }}
                />
            ) : null}
        </PaletteContext.Provider>
    );
}
