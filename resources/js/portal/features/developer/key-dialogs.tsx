import React, { useState } from 'react';
import { ActionDialog } from '@/components/developer/ActionDialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { addresses, type Key, type KeyChange } from './keys';
import { Segmented } from './segmented';

function KeyKindField({
    t,
    environment,
    onChange,
    liveBlocked,
}: {
    t: Translate;
    environment: 'test' | 'live';
    onChange: (env: 'test' | 'live') => void;
    liveBlocked: string | null;
}): React.ReactElement {
    return (
        <fieldset className="space-y-1.5">
            <legend className="text-sm font-medium">{t('keys.create.kind')}</legend>
            <Segmented
                label={t('keys.create.kind')}
                value={environment}
                onChange={onChange}
                options={[
                    { value: 'test', label: t('env.test') },
                    { value: 'live', label: t('env.live'), disabled: liveBlocked !== null },
                ]}
            />
            {liveBlocked === null ? null : <p className="text-xs text-muted-foreground">{liveBlocked}</p>}
        </fieldset>
    );
}

function KeyAddressesField({
    t,
    value,
    onChange,
    required,
}: {
    t: Translate;
    value: string;
    onChange: (value: string) => void;
    required: boolean;
}): React.ReactElement {
    return (
        <div className="space-y-1.5">
            <Label htmlFor="key-cidrs">
                {required ? t('keys.create.addresses') : t('keys.create.addressesOptional')}
            </Label>
            <Textarea
                id="key-cidrs"
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                placeholder="203.0.113.0/24"
                rows={2}
            />
            <p className="text-xs text-muted-foreground">{t('keys.create.addressesHelp')}</p>
        </div>
    );
}

/** A new key: its name, test or live, and the addresses it may be used from. */
export function CreateKeyDialog({
    run,
    t,
    open,
    requireAllowlist,
    liveBlocked,
    onClose,
    onCreated,
}: {
    run: Run;
    t: Translate;
    open: boolean;
    requireAllowlist: boolean;
    liveBlocked: string | null;
    onClose: () => void;
    onCreated: (key: Key, secret: string) => void;
}): React.ReactElement {
    const [name, setName] = useState('');
    const [environment, setEnvironment] = useState<'test' | 'live'>('test');
    const [cidrs, setCidrs] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const submit = async (): Promise<void> => {
        if (name.trim() === '') {
            setError(t('keys.create.nameNeeded'));
            return;
        }
        setBusy(true);
        setError(null);
        const result = await run(() =>
            sendJson('/portal/developer/keys', 'POST', { name, environment, cidrs: addresses(cidrs) }),
        );
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        setName('');
        setCidrs('');
        onCreated(result.data['key'] as Key, String(result.data['secret']));
    };

    return (
        <ActionDialog
            open={open}
            title={t('keys.create.title')}
            description={t('keys.create.body')}
            confirmLabel={t('keys.create.confirm')}
            cancelLabel={t('common.cancel')}
            busy={busy}
            error={error}
            onConfirm={() => void submit()}
            onClose={onClose}
        >
            <div className="space-y-1.5">
                <Label htmlFor="key-name">{t('keys.create.name')}</Label>
                <Input
                    id="key-name"
                    value={name}
                    onChange={(e) => {
                        setName(e.target.value);
                    }}
                    placeholder={t('keys.create.namePlaceholder')}
                    maxLength={80}
                />
            </div>
            <KeyKindField t={t} environment={environment} onChange={setEnvironment} liveBlocked={liveBlocked} />
            <KeyAddressesField
                t={t}
                value={cidrs}
                onChange={setCidrs}
                required={environment === 'live' && requireAllowlist}
            />
        </ActionDialog>
    );
}

/** A new address list for a key that keeps its secret. */
export function AddressesDialog({
    run,
    t,
    target,
    onClose,
    onSaved,
}: {
    run: Run;
    t: Translate;
    target: Key | null;
    onClose: () => void;
    onSaved: (key: Key) => void;
}): React.ReactElement {
    // The page keys this dialog by the key it edits, so the list starts from that key each time.
    const [cidrs, setCidrs] = useState(target?.cidrs.join('\n') ?? '');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const submit = async (): Promise<void> => {
        if (target === null) return;
        setBusy(true);
        const result = await run(() =>
            sendJson(`/portal/developer/keys/${target.id}`, 'PATCH', { cidrs: addresses(cidrs) }),
        );
        setBusy(false);
        if (result === null) return;
        if (result.ok) onSaved(result.data['key'] as Key);
        else setError(firstError(result.data));
    };

    return (
        <ActionDialog
            open={target !== null}
            title={t('keys.addressesTitle', { name: target?.name ?? '' })}
            description={t('keys.addressesBody')}
            confirmLabel={t('common.save')}
            cancelLabel={t('common.cancel')}
            busy={busy}
            error={error}
            onConfirm={() => void submit()}
            onClose={onClose}
        >
            <Textarea
                aria-label={t('keys.col.addresses')}
                value={cidrs}
                onChange={(e) => {
                    setCidrs(e.target.value);
                }}
                placeholder="203.0.113.0/24"
                rows={3}
            />
        </ActionDialog>
    );
}

/** Rotate, revoke, pause or resume, each after a sentence that says what it does. */
export function ChangeKeyDialog({
    run,
    t,
    pending,
    onClose,
    onDone,
}: {
    run: Run;
    t: Translate;
    pending: { key: Key; change: KeyChange } | null;
    onClose: () => void;
    onDone: (changed: Key[], secret: string | null) => void;
}): React.ReactElement {
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const change = pending?.change ?? 'rotate';

    const submit = async (): Promise<void> => {
        if (pending === null) return;
        setBusy(true);
        setError(null);
        const result = await run(() => sendJson(`/portal/developer/keys/${pending.key.id}/${pending.change}`));
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        const changed = [result.data['key'] as Key, ...(change === 'rotate' ? [result.data['old'] as Key] : [])];
        onDone(changed, change === 'rotate' ? String(result.data['secret']) : null);
    };

    return (
        <ActionDialog
            open={pending !== null}
            title={t(`keys.${change}.title`, { name: pending?.key.name ?? '' })}
            description={t(`keys.${change}.body`)}
            confirmLabel={t(`keys.${change}`)}
            cancelLabel={t('common.cancel')}
            destructive={change === 'revoke'}
            busy={busy}
            error={error}
            onConfirm={() => void submit()}
            onClose={() => {
                setError(null);
                onClose();
            }}
        />
    );
}
