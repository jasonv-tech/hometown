import type { ReactElement } from 'react';
import React, { createContext, useMemo } from 'react';
import type { User, ProfileContext } from '@/types/user';
import type { ChatThreadWithLatestMessage } from '@/types/chat';
import { csrfToken } from '@/lib/csrf';

interface WebAppContextValue {
    user: User | null;
    profileContext: ProfileContext | null;
    chats: ChatThreadWithLatestMessage[];
    email: string | null;
    csrfToken: string;
}

const WebAppContext = createContext<WebAppContextValue | undefined>(undefined);

/** A data attribute Blade wrote as JSON, read as the shape the page was given. */
function parsed<T>(raw: string | undefined, fallback: T): T {
    return raw ? (JSON.parse(raw) as T) : fallback;
}

function parseContainerData(): Omit<WebAppContextValue, 'csrfToken'> {
    const container = document.getElementById('web-app') ?? document.getElementById('app');
    if (!container) {
        return { user: null, profileContext: null, chats: [], email: null };
    }

    const { dataset } = container;

    return {
        user: parsed<User | null>(dataset['user'], null),
        profileContext: parsed<ProfileContext | null>(dataset['profileContext'], null),
        chats: parsed<ChatThreadWithLatestMessage[]>(dataset['chats'], []),
        email: dataset['email'] ?? null,
    };
}

export function WebAppProvider({ children }: { children: React.ReactNode }): ReactElement {
    const value = useMemo<WebAppContextValue>(() => {
        const data = parseContainerData();
        return {
            ...data,
            csrfToken: csrfToken(),
        };
    }, []);

    return <WebAppContext.Provider value={value}>{children}</WebAppContext.Provider>;
}
