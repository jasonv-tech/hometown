import { useEffect, useState } from 'react';
import { readJson } from '@/lib/json';

export interface SuggestedPrompt {
    text: string;
    fullPrompt: string;
}

interface PromptsReply {
    prompts: { label: string; prompt: string }[];
    placeholder?: string;
    has_location?: boolean;
}

/** Shown until the personalized ones arrive, and kept when they do not. */
const STARTER_PROMPTS: SuggestedPrompt[] = [
    {
        text: 'I need someone to prune my garden',
        fullPrompt:
            "I need someone to prune my garden this week. What's the availability and estimated cost in my area?",
    },
    {
        text: 'Install a ceiling fan',
        fullPrompt: 'Can you find a contractor to install a ceiling fan? Include availability and average pricing.',
    },
    {
        text: 'Fix a leaking faucet',
        fullPrompt: 'I have a leaking faucet. Please suggest nearby plumbers and estimated cost.',
    },
    {
        text: 'Paint a bedroom',
        fullPrompt: 'I need a painter to paint a 12x12 bedroom. Provide quotes and earliest schedule.',
    },
];

export interface PersonalizedPrompts {
    prompts: SuggestedPrompt[];
    placeholder: string;
    hasLocationData: boolean;
    isLoading: boolean;
}

/** Four suggestions for this customer's area, and the input's placeholder to match. */
export function usePersonalizedPrompts(): PersonalizedPrompts {
    const [state, setState] = useState<PersonalizedPrompts>({
        prompts: STARTER_PROMPTS,
        placeholder: 'Type your message…',
        hasLocationData: false,
        isLoading: true,
    });

    useEffect(() => {
        const done = (): void => {
            setState((prev) => ({ ...prev, isLoading: false }));
        };
        const leaving = new AbortController();
        fetch('/portal/chat/personalized-prompts?count=4', { signal: leaving.signal })
            .then(async (response) => {
                if (!response.ok) return;
                const data = await readJson<PromptsReply>(response);
                setState({
                    prompts: data.prompts.map((p) => ({ text: p.label, fullPrompt: p.prompt })),
                    placeholder: data.placeholder ?? 'Type your message…',
                    hasLocationData: data.has_location ?? false,
                    isLoading: false,
                });
            })
            .catch(() => undefined)
            .finally(done);
        return () => {
            leaving.abort();
        };
    }, []);

    return state;
}
