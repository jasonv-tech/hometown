import React, { useState } from 'react';
import { toast } from 'sonner';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';

/** Whether a key also pauses, and not only warns, when its traffic looks unusual: one switch per environment. */

export interface AutoPause {
    test: boolean;
    live: boolean;
}

const isAutoPause = (value: unknown): value is AutoPause =>
    typeof value === 'object' &&
    value !== null &&
    typeof (value as Record<string, unknown>)['test'] === 'boolean' &&
    typeof (value as Record<string, unknown>)['live'] === 'boolean';

export function AutoPauseCard({ initial, run, t }: { initial: AutoPause; run: Run; t: Translate }): React.ReactElement {
    const [state, setState] = useState(initial);
    const [saving, setSaving] = useState(false);
    const change = async (environment: keyof AutoPause, on: boolean): Promise<void> => {
        setSaving(true);
        const result = await run(() => sendJson('/portal/developer/keys/auto-pause', 'PUT', { environment, on }));
        setSaving(false);
        if (result === null) return;
        if (!result.ok) {
            toast.error(firstError(result.data));
            return;
        }
        const next = result.data['auto_pause'];
        if (isAutoPause(next)) setState(next);
    };

    return (
        <Card className="mt-6">
            <CardHeader>
                <CardTitle className="text-base">{t('keys.autoPause.title')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p className="text-sm text-muted-foreground">{t('keys.autoPause.body')}</p>
                <div className="grid gap-3 sm:grid-cols-2">
                    {(['test', 'live'] as const).map((environment) => (
                        <div
                            key={environment}
                            className="flex items-center justify-between gap-4 rounded-lg border border-border px-4 py-3"
                        >
                            <Label htmlFor={`auto-pause-${environment}`} className="text-sm font-medium">
                                {t(environment === 'test' ? 'keys.autoPause.test' : 'keys.autoPause.live')}
                            </Label>
                            <Switch
                                id={`auto-pause-${environment}`}
                                checked={state[environment]}
                                disabled={saving}
                                onCheckedChange={(on) => {
                                    void change(environment, on);
                                }}
                            />
                        </div>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}
