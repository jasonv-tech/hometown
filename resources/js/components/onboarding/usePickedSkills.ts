import { useEffect, useState } from 'react';
import { readJson } from '@/lib/json';

export interface PickedSkill {
    id: number;
    name: string;
    specialty: string;
    icon: string;
}

interface SpecialtyRow {
    name: string;
    icon?: string | null;
    subtypes?: { id: number; name: string; icon?: string | null }[] | null;
}

/** Every service by id, with its trade's name and an icon. */
async function skillDictionary(signal: AbortSignal): Promise<Map<number, PickedSkill>> {
    const response = await fetch('/api/specialties', { signal });
    if (!response.ok) throw new Error('Unable to load specialties');
    const dictionary = new Map<number, PickedSkill>();
    for (const spec of await readJson<SpecialtyRow[]>(response)) {
        for (const sub of spec.subtypes ?? []) {
            dictionary.set(sub.id, {
                id: sub.id,
                name: sub.name,
                specialty: spec.name,
                icon: sub.icon ?? spec.icon ?? '⚡',
            });
        }
    }
    return dictionary;
}

export interface PickedSkills {
    skills: PickedSkill[];
    loading: boolean;
    failed: boolean;
}

/** The services the pro picked on the skills screen, named and grouped by trade. */
export function usePickedSkills(selectedIds: (number | string)[] | null): PickedSkills {
    const [state, setState] = useState<PickedSkills>({ skills: [], loading: true, failed: false });

    useEffect(() => {
        const leaving = new AbortController();
        skillDictionary(leaving.signal)
            .then((dictionary) => {
                const skills = (selectedIds ?? []).flatMap((id) => dictionary.get(Number(id)) ?? []);
                setState({ skills, loading: false, failed: false });
            })
            .catch(() => {
                if (!leaving.signal.aborted) setState({ skills: [], loading: false, failed: true });
            });
        return () => {
            leaving.abort();
        };
    }, [selectedIds]);

    return state;
}
