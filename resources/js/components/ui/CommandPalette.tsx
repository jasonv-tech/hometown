import type { ReactElement } from 'react';
import * as React from 'react';
import { Command } from 'cmdk';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { Search } from 'lucide-react';
import { cn } from '@/lib/utils';

export interface CommandItem {
    id: string;
    label: string;
    group?: string;
    icon?: React.ReactNode;
    shortcut?: string[];
    onSelect: () => void;
    keywords?: string[];
}

interface CommandPaletteProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    items: CommandItem[];
    placeholder?: string;
}

function PaletteItem({ item, onDone }: { item: CommandItem; onDone: () => void }): ReactElement {
    return (
        <Command.Item
            value={[item.label, ...(item.keywords ?? [])].join(' ')}
            onSelect={() => {
                item.onSelect();
                onDone();
            }}
            className="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm text-foreground aria-selected:bg-muted"
        >
            <div className="flex items-center gap-3">
                {item.icon ? <span className="text-muted-foreground">{item.icon}</span> : null}
                <span>{item.label}</span>
            </div>
            {item.shortcut ? (
                <div className="flex items-center gap-1">
                    {item.shortcut.map((k) => (
                        <kbd
                            key={k}
                            className="rounded border border-border bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground"
                        >
                            {k}
                        </kbd>
                    ))}
                </div>
            ) : null}
        </Command.Item>
    );
}

export function CommandPalette({
    open,
    onOpenChange,
    items,
    placeholder = 'Type a command or search…',
}: CommandPaletteProps): ReactElement {
    const groups = React.useMemo(() => {
        const map = new Map<string, CommandItem[]>();
        for (const item of items) {
            const key = item.group ?? 'General';
            map.set(key, [...(map.get(key) ?? []), item]);
        }
        return Array.from(map.entries());
    }, [items]);

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/40 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
                <DialogPrimitive.Content
                    className={cn(
                        'fixed top-1/4 left-1/2 z-50 w-[92vw] max-w-2xl -translate-x-1/2 overflow-hidden rounded-2xl border border-border bg-card shadow-md outline-none',
                        'data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0',
                    )}
                >
                    <DialogPrimitive.Title className="sr-only">Command palette</DialogPrimitive.Title>
                    <Command label="Command Menu" className="flex h-full flex-col">
                        <div className="flex items-center gap-3 border-b border-border px-4">
                            <Search className="h-4 w-4 text-muted-foreground" />
                            <Command.Input
                                placeholder={placeholder}
                                className="flex-1 bg-transparent py-4 text-sm outline-none placeholder:text-muted-foreground"
                            />
                        </div>
                        <Command.List className="max-h-[360px] overflow-y-auto p-2">
                            <Command.Empty className="px-3 py-8 text-center text-sm text-muted-foreground">
                                No matches found.
                            </Command.Empty>
                            {groups.map(([group, groupItems]) => (
                                <Command.Group
                                    key={group}
                                    heading={group}
                                    className="px-1 py-1 text-xs font-medium text-muted-foreground [&_[cmdk-group-heading]]:px-2 [&_[cmdk-group-heading]]:py-1.5"
                                >
                                    {groupItems.map((item) => (
                                        <PaletteItem
                                            key={item.id}
                                            item={item}
                                            onDone={() => {
                                                onOpenChange(false);
                                            }}
                                        />
                                    ))}
                                </Command.Group>
                            ))}
                        </Command.List>
                    </Command>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}

export function useCommandPaletteHotkey(setOpen: (open: boolean) => void): void {
    React.useEffect(() => {
        const handler = (e: KeyboardEvent): void => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                setOpen(true);
            }
        };
        window.addEventListener('keydown', handler);
        return () => {
            window.removeEventListener('keydown', handler);
        };
    }, [setOpen]);
}
