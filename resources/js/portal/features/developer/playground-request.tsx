import React from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Translate } from '@/portal/copy/use-copy';
import { curlFor, type Draft, type Region } from './playground';
import { PhotoPicker, RequestOptions } from './playground-fields';

/** The test key, kept in this page only. */
function KeyField({
    t,
    value,
    onChange,
}: {
    t: Translate;
    value: string;
    onChange: (key: string) => void;
}): React.ReactElement {
    return (
        <div className="space-y-1.5">
            <Label htmlFor="pg-key">{t('playground.key')}</Label>
            <Input
                id="pg-key"
                type="password"
                autoComplete="off"
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                placeholder="hw_test_…"
                className="font-mono text-xs"
            />
            <p className="text-xs text-muted-foreground">{t('playground.keyHelp')}</p>
        </div>
    );
}

/** The request side of the playground: the key, what to estimate, how, and the curl that does the same. */
export function RequestCard({
    t,
    host,
    regions,
    draft,
    onDraft,
    keyText,
    onKey,
    busy,
    error,
    onSend,
}: {
    t: Translate;
    host: string;
    regions: Region[];
    draft: Draft;
    onDraft: (draft: Draft) => void;
    keyText: string;
    onKey: (key: string) => void;
    busy: boolean;
    error: string | null;
    onSend: () => void;
}): React.ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('playground.request')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <KeyField t={t} value={keyText} onChange={onKey} />
                <div className="space-y-1.5">
                    <Label htmlFor="pg-text">{t('playground.text')}</Label>
                    <Textarea
                        id="pg-text"
                        rows={3}
                        value={draft.text}
                        onChange={(e) => {
                            onDraft({ ...draft, text: e.target.value });
                        }}
                    />
                    <p className="text-xs text-muted-foreground">{t('playground.textHelp')}</p>
                </div>
                <PhotoPicker
                    photos={draft.photos}
                    onChange={(photos) => {
                        onDraft({ ...draft, photos });
                    }}
                    t={t}
                />
                <RequestOptions draft={draft} regions={regions} onChange={onDraft} t={t} />
                {error === null ? null : (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
                <Button
                    onClick={onSend}
                    loading={busy}
                    disabled={keyText.trim() === '' || (draft.text.trim() === '' && draft.photos.length === 0)}
                >
                    {t('playground.send')}
                </Button>
                <pre className="overflow-x-auto rounded-md bg-muted px-3 py-2.5 text-xs leading-relaxed text-foreground">
                    {curlFor(host, draft)}
                </pre>
            </CardContent>
        </Card>
    );
}
