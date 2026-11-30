import React from 'react';
import { IconPhoto, IconX } from '@/components/icons';
import type { Translate } from '@/portal/copy/use-copy';
import { ChoiceField } from './choice-field';
import { MAX_PHOTOS, readPhoto, type Draft, type Photo, type Region } from './playground';

const LOCALES = ['en-US', 'en-GB', 'es-MX', 'es-ES'] as const;

/** Up to four photos, each removable, read in the browser and sent as base64. */
export function PhotoPicker({
    photos,
    onChange,
    t,
}: {
    photos: Photo[];
    onChange: (photos: Photo[]) => void;
    t: Translate;
}): React.ReactElement {
    const add = async (files: FileList | null): Promise<void> => {
        const picked = [...(files ?? [])].slice(0, MAX_PHOTOS - photos.length);
        onChange([...photos, ...(await Promise.all(picked.map(readPhoto)))]);
    };

    return (
        <div className="space-y-1.5">
            <span className="text-sm font-medium">{t('playground.photos', { max: MAX_PHOTOS })}</span>
            <div className="flex flex-wrap items-center gap-2">
                {photos.map((p, i) => (
                    <span
                        key={`${p.name}-${String(i)}`}
                        className="inline-flex h-9 items-center gap-1.5 rounded-md bg-muted px-3 text-sm"
                    >
                        {p.name}
                        <button
                            type="button"
                            aria-label={t('playground.removePhoto', { name: p.name })}
                            onClick={() => {
                                onChange([...photos.slice(0, i), ...photos.slice(i + 1)]);
                            }}
                        >
                            <IconX className="h-3 w-3" />
                        </button>
                    </span>
                ))}
                {photos.length < MAX_PHOTOS ? (
                    <label className="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-input bg-background px-3 text-sm font-medium text-foreground focus-within:ring-2 focus-within:ring-ring hover:bg-muted">
                        <IconPhoto className="h-4 w-4" /> {t('playground.addPhoto')}
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            className="sr-only"
                            onChange={(e) => void add(e.target.files)}
                        />
                    </label>
                ) : null}
            </div>
        </div>
    );
}

/** Region, language and mode of the request. */
export function RequestOptions({
    draft,
    regions,
    onChange,
    t,
}: {
    draft: Draft;
    regions: Region[];
    onChange: (draft: Draft) => void;
    t: Translate;
}): React.ReactElement {
    return (
        <div className="grid gap-3 sm:grid-cols-[2fr_1fr_1fr]">
            <ChoiceField
                id="pg-region"
                label={t('playground.region')}
                value={draft.region}
                options={regions.map((r) => ({ value: r.code, label: r.name }))}
                onChange={(region) => {
                    onChange({ ...draft, region });
                }}
            />
            <ChoiceField
                id="pg-locale"
                label={t('playground.locale')}
                value={draft.locale}
                options={LOCALES.map((l) => ({ value: l, label: t(`locale.${l}`) }))}
                onChange={(locale) => {
                    onChange({ ...draft, locale });
                }}
            />
            <ChoiceField
                id="pg-mode"
                label={t('playground.mode')}
                value={draft.mode}
                options={[
                    { value: 'sync', label: 'sync' },
                    { value: 'async', label: 'async' },
                ]}
                onChange={(mode) => {
                    onChange({ ...draft, mode: mode === 'async' ? 'async' : 'sync' });
                }}
            />
        </div>
    );
}
