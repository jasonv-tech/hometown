import { Head, Link, router } from '@inertiajs/react';
import { useState, type ReactElement } from 'react';
import { BookOpen, Plus, FileText, CheckCircle2, Pencil } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { StatCard } from '@/admin/patterns/stat-card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Select } from '@/admin/ui/select';
import { formatRelative } from '@/admin/lib/formatters';

interface Article {
    id: number;
    slug: string;
    title: string;
    excerpt: string | null;
    language: string;
    published_at: string | null;
    updated_at: string;
    category: { id: number; slug: string; title: string };
}

interface Category {
    id: number;
    slug: string;
    title: string;
}

interface Props {
    articles: { data: Article[]; meta: { current_page: number; last_page: number; total: number } };
    categories: Category[];
    filters: { q: string; category: string };
    stats: { total: number; published: number; drafts: number };
}

const COLUMNS: Column<Article>[] = [
    {
        key: 'title',
        header: 'Article',
        render: (row) => (
            <Link href={`/dashboard/v2/help/${String(row.id)}/edit`} className="block hover:underline">
                <div className="font-medium text-[hsl(var(--v2-fg))]">{row.title}</div>
                <div className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                    /help/{row.category.slug}/{row.slug}
                </div>
            </Link>
        ),
    },
    {
        key: 'category',
        header: 'Category',
        render: (row) => <Badge tone="neutral">{row.category.title}</Badge>,
    },
    {
        key: 'lang',
        header: 'Lang',
        render: (row) => <span className="text-xs text-[hsl(var(--v2-fg-muted))] uppercase">{row.language}</span>,
    },
    {
        key: 'status',
        header: 'Status',
        render: (row) =>
            row.published_at ? <Badge tone="success">Published</Badge> : <Badge tone="warning">Draft</Badge>,
    },
    {
        key: 'updated',
        header: 'Updated',
        render: (row) => (
            <span className="text-xs text-[hsl(var(--v2-fg-muted))]">{formatRelative(row.updated_at)}</span>
        ),
    },
    {
        key: 'actions',
        header: '',
        render: (row) => (
            <Button variant="outline" size="sm" asChild>
                <Link href={`/dashboard/v2/help/${String(row.id)}/edit`}>
                    <Pencil className="size-3.5" /> Edit
                </Link>
            </Button>
        ),
    },
];

function HelpFilters({ categories, filters }: Pick<Props, 'categories' | 'filters'>): ReactElement {
    const [q, setQ] = useState(filters.q);

    const setQuery = (next: string): void => {
        setQ(next);
        router.get(
            '/dashboard/v2/help',
            { q: next, category: filters.category },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    const setCategory = (slug: string): void => {
        router.get('/dashboard/v2/help', { q, category: slug }, { preserveScroll: true, preserveState: true });
    };

    return (
        <>
            {/* A list, not a row of tabs: the categories outgrew the width a row has. */}
            <Select
                className="w-full md:w-60"
                aria-label="Category"
                value={filters.category}
                onChange={(e) => {
                    setCategory(e.target.value);
                }}
            >
                <option value="">All categories</option>
                {categories.map((c) => (
                    <option key={c.slug} value={c.slug}>
                        {c.title}
                    </option>
                ))}
            </Select>
            <Input
                value={q}
                onChange={(e) => {
                    setQuery(e.target.value);
                }}
                placeholder="Search articles…"
                aria-label="Search articles"
                className="w-full md:w-72"
            />
        </>
    );
}

export default function HelpArticlesIndex({ articles, categories, filters, stats }: Props): ReactElement {
    return (
        <>
            <Head title="Help articles" />
            <Shell
                breadcrumbs={[{ label: 'Help articles' }]}
                title="Help articles"
                actions={
                    <Button asChild>
                        <Link href="/dashboard/v2/help/new">
                            <Plus className="size-4" /> New article
                        </Link>
                    </Button>
                }
            >
                <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-3">
                    <StatCard label="Articles" value={stats.total} icon={BookOpen} />
                    <StatCard label="Published" value={stats.published} icon={CheckCircle2} tone="success" />
                    {/* The whole row on a phone, so no card sits alone in a half. */}
                    <div className="col-span-2 xl:col-span-1">
                        <StatCard label="Drafts" value={stats.drafts} icon={FileText} tone="warning" />
                    </div>
                </div>

                <div className="mt-6">
                    <DataTable
                        // The page's own filters sit in the table's toolbar, on one row with the CSV button.
                        searchable={false}
                        toolbar={<HelpFilters categories={categories} filters={filters} />}
                        columns={COLUMNS}
                        rows={articles.data}
                        rowKey={(row) => row.id}
                        meta={
                            articles.meta as {
                                current_page: number;
                                last_page: number;
                                per_page: number;
                                total: number;
                            }
                        }
                        basePath="/dashboard/v2/help"
                        emptyTitle="No articles yet"
                        emptyDescription="Use the New article button to start writing the first one."
                    />
                </div>
            </Shell>
        </>
    );
}
