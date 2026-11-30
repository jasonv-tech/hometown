import { useState } from 'react';
import type { Key, KeyChange } from './keys';

export interface KeyList {
    keys: Key[];
    replace: (...changed: Key[]) => void;
    creating: boolean;
    setCreating: (open: boolean) => void;
    pending: { key: Key; change: KeyChange } | null;
    setPending: (pending: { key: Key; change: KeyChange } | null) => void;
    editing: Key | null;
    setEditing: (key: Key | null) => void;
    secret: string | null;
    setSecret: (secret: string | null) => void;
}

/** The keys page's state: the list, newest first, and which dialog is open for which key. */
export function useKeyList(initial: Key[]): KeyList {
    const [keys, setKeys] = useState(initial);
    const [creating, setCreating] = useState(false);
    const [pending, setPending] = useState<{ key: Key; change: KeyChange } | null>(null);
    const [editing, setEditing] = useState<Key | null>(null);
    const [secret, setSecret] = useState<string | null>(null);

    const replace = (...changed: Key[]): void => {
        setKeys((list) => {
            const rest = list.filter((k) => !changed.some((c) => c.id === k.id));
            return [...changed, ...rest].sort((a, b) => (b.created_at ?? '').localeCompare(a.created_at ?? ''));
        });
    };

    return { keys, replace, creating, setCreating, pending, setPending, editing, setEditing, secret, setSecret };
}
