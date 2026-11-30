import { describe, expect, it } from 'vitest';
import { describeActivity } from '@/portal/features/developer/activity-words';
import { translator } from '@/portal/copy/use-copy';
import type { ActivityItem } from '@/portal/features/developer/types';

const item = (type: string, details: Record<string, unknown>): ActivityItem => ({
    at: '2026-10-18T12:00:00Z',
    type,
    key: 'key_1',
    key_name: 'Server',
    actor: 'you',
    details,
});

describe('an activity line', () => {
    it('names the environment in the reader’s language', () => {
        const line = item('account.auto_pause_on', { environment: 'live' });
        expect(describeActivity(line, translator('en'))).toBe('Pause on unusual traffic turned on (Live)');
        expect(describeActivity(line, translator('es'))).toBe('Pausa por tráfico inusual activada (Live)');
    });

    it('names the key and reads an unknown type as a plain account change', () => {
        expect(describeActivity(item('key.created', {}), translator('en'))).toBe('Key created: Server');
        expect(describeActivity(item('account.something_new', {}), translator('es'))).toBe(
            translator('es')('activity.other'),
        );
    });
});
