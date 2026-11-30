import type { ReactElement } from 'react';
import * as React from 'react';
import { formatInTimeZone, fromZonedTime } from 'date-fns-tz';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { BUSINESS_TIME_ZONE } from '@/lib/formatters';
import { localPreview } from './markdownPreview';

export interface Category {
    id: number;
    slug: string;
    title: string;
}

export interface ArticleValues {
    id: number | null;
    article_category_id: number | null;
    slug: string;
    title: string;
    excerpt: string;
    body_md: string;
    tags: string[];
    language: string;
    published_at: string | null;
}

export interface FormParts {
    data: ArticleValues;
    setData: <K extends keyof ArticleValues>(key: K, value: ArticleValues[K]) => void;
    errors: Partial<Record<keyof ArticleValues, string>>;
}

function FieldError({ message }: { message: string | undefined }): ReactElement | null {
    return message ? <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">{message}</p> : null;
}

function Preview({ markdown }: { markdown: string }): ReactElement {
    return (
        <div
            className="prose prose-sm mt-1 max-w-none rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] px-4 py-3"
            // eslint-disable-next-line @eslint-react/dom-no-dangerously-set-innerhtml -- localPreview escapes the whole article before it adds its own tags
            dangerouslySetInnerHTML={{ __html: localPreview(markdown) }}
        />
    );
}

// Shown and read in Central Time: the stored UTC time shown as it was moved the article by five or six hours each
// time it was saved.
const centralInput = (iso: string | null): string =>
    iso ? formatInTimeZone(new Date(iso), BUSINESS_TIME_ZONE, "yyyy-MM-dd'T'HH:mm") : '';
const fromCentralInput = (value: string): string | null =>
    value ? fromZonedTime(value, BUSINESS_TIME_ZONE).toISOString() : null;

export function ArticleCard({
    data,
    setData,
    errors,
    showPreview,
}: FormParts & { showPreview: boolean }): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <CardTitle>Article</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <div>
                    <Label htmlFor="title">Title</Label>
                    <Input
                        id="title"
                        value={data.title}
                        onChange={(e) => {
                            setData('title', e.target.value);
                        }}
                    />
                    <FieldError message={errors.title} />
                </div>

                <div>
                    <Label htmlFor="slug">Web address</Label>
                    <Input
                        id="slug"
                        value={data.slug}
                        onChange={(e) => {
                            setData('slug', e.target.value.replace(/[^a-z0-9-]/g, ''));
                        }}
                        placeholder="Made from the title if left empty"
                    />
                    <FieldError message={errors.slug} />
                </div>

                <div>
                    <Label htmlFor="excerpt">Excerpt</Label>
                    <textarea
                        id="excerpt"
                        value={data.excerpt}
                        onChange={(e) => {
                            setData('excerpt', e.target.value);
                        }}
                        className="mt-1 h-20 w-full rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] px-3 py-2 text-sm"
                        placeholder="One-sentence summary shown in lists and search results."
                    />
                    <FieldError message={errors.excerpt} />
                </div>

                <div>
                    <Label htmlFor="body_md">Article</Label>
                    {showPreview ? (
                        <Preview markdown={data.body_md} />
                    ) : (
                        <textarea
                            id="body_md"
                            value={data.body_md}
                            onChange={(e) => {
                                setData('body_md', e.target.value);
                            }}
                            className="mt-1 h-[420px] w-full rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] px-3 py-2 font-mono text-sm leading-relaxed"
                            placeholder={
                                '## How it works\n\nWrite the article here. Start a heading with ##, put **two stars** around bold words, and start a list line with a dash.'
                            }
                        />
                    )}
                    <FieldError message={errors.body_md} />
                </div>
            </CardContent>
        </Card>
    );
}

export function PublishingCard({
    data,
    setData,
    errors,
    categories,
}: FormParts & { categories: Category[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Publishing</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <div>
                    <Label htmlFor="article_category_id">Category</Label>
                    <Select
                        id="article_category_id"
                        value={data.article_category_id ?? ''}
                        onChange={(e) => {
                            setData('article_category_id', e.target.value ? Number(e.target.value) : null);
                        }}
                        className="w-full"
                    >
                        <option value="">Pick a category</option>
                        {categories.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.title}
                            </option>
                        ))}
                    </Select>
                    <FieldError message={errors.article_category_id} />
                </div>

                <div>
                    <Label htmlFor="language">Language</Label>
                    <Select
                        id="language"
                        value={data.language}
                        onChange={(e) => {
                            setData('language', e.target.value);
                        }}
                        className="w-full"
                    >
                        <option value="en">English</option>
                        <option value="es">Español</option>
                    </Select>
                </div>

                <div>
                    <Label htmlFor="published_at">Publish on (Central Time)</Label>
                    <Input
                        id="published_at"
                        type="datetime-local"
                        // Shown and read in Central Time: the stored UTC time shown as it was moved
                        // the article by five or six hours each time it was saved.
                        value={centralInput(data.published_at)}
                        onChange={(e) => {
                            setData('published_at', fromCentralInput(e.target.value));
                        }}
                    />
                    <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                        {data.published_at
                            ? 'People can read it from this date.'
                            : 'Leave it empty to keep the article as a draft.'}
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}

export function TagsCard({ data, setData }: Omit<FormParts, 'errors'>): ReactElement {
    const [tagInput, setTagInput] = React.useState('');
    const addTag = (): void => {
        const t = tagInput.trim().toLowerCase();
        if (!t || data.tags.includes(t)) return;
        setData('tags', [...data.tags, t]);
        setTagInput('');
    };
    return (
        <Card>
            <CardHeader>
                <CardTitle>Tags</CardTitle>
            </CardHeader>
            <CardContent>
                <div className="flex flex-wrap gap-2">
                    {data.tags.map((t) => (
                        <button
                            key={t}
                            type="button"
                            onClick={() => {
                                setData(
                                    'tags',
                                    data.tags.filter((x) => x !== t),
                                );
                            }}
                            className="inline-flex items-center gap-1 rounded-full border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] px-2 py-0.5 text-xs hover:bg-[hsl(var(--v2-surface-3))]"
                        >
                            {t} <span aria-hidden>×</span>
                        </button>
                    ))}
                </div>
                <div className="mt-2 flex gap-2">
                    <Input
                        value={tagInput}
                        onChange={(e) => {
                            setTagInput(e.target.value);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                addTag();
                            }
                        }}
                        placeholder="add tag and Enter"
                    />
                    <Button type="button" variant="outline" onClick={addTag}>
                        Add
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}
