import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import { toast } from 'sonner';
import { ArrowLeft, Eye, Save, Trash2 } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import {
    ArticleCard,
    PublishingCard,
    TagsCard,
    type ArticleValues,
    type Category,
} from '@/admin/features/help/EditorCards';

interface Props {
    mode: 'create' | 'edit';
    /** A new article comes without an excerpt or tags. */
    article: Omit<ArticleValues, 'excerpt' | 'tags'> & { excerpt: string | null; tags: string[] | null };
    categories: Category[];
}

export default function HelpArticleEditor({ mode, article, categories }: Props): ReactElement {
    const isEdit = mode === 'edit';
    const { data, setData, errors, processing, post, put } = useForm<ArticleValues>({
        ...article,
        excerpt: article.excerpt ?? '',
        tags: article.tags ?? [],
    });
    const [showPreview, setShowPreview] = React.useState(false);
    const { confirm, ConfirmDialog } = useConfirm();

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const action = isEdit ? `/dashboard/v2/help/${String(article.id)}` : '/dashboard/v2/help';
        const fn = isEdit ? put : post;
        fn(action, {
            preserveScroll: true,
            onSuccess: () => toast.success('Saved'),
            onError: () => toast.error('Check the form'),
        });
    };

    const remove = async () => {
        if (!isEdit) return;
        const ok = await confirm({
            title: 'Delete article?',
            description: 'This is permanent. The article will disappear from /help and from search results.',
            confirmLabel: 'Delete',
            variant: 'danger',
        });
        if (!ok) return;
        router.delete(`/dashboard/v2/help/${String(article.id)}`, {
            onSuccess: () => toast.success('Deleted'),
        });
    };

    return (
        <>
            <Head title={isEdit ? `Edit · ${data.title || 'Article'}` : 'New article'} />
            <Shell
                breadcrumbs={[
                    { label: 'Help articles', href: '/dashboard/v2/help' },
                    { label: isEdit ? 'Edit' : 'New' },
                ]}
                title={isEdit ? `Edit article` : 'New article'}
                actions={
                    <div className="flex gap-2">
                        <Link href="/dashboard/v2/help">
                            <Button variant="outline">
                                <ArrowLeft className="size-4" /> Back
                            </Button>
                        </Link>
                        <Button
                            variant="outline"
                            onClick={() => {
                                setShowPreview((v) => !v);
                            }}
                        >
                            <Eye className="size-4" /> {showPreview ? 'Edit' : 'Preview'}
                        </Button>
                        {isEdit ? (
                            <Button variant="outline" onClick={() => void remove()}>
                                <Trash2 className="size-4" /> Delete
                            </Button>
                        ) : null}
                    </div>
                }
                contain="wide"
            >
                <form onSubmit={submit} className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <ArticleCard data={data} setData={setData} errors={errors} showPreview={showPreview} />
                    <div className="space-y-4">
                        <PublishingCard data={data} setData={setData} errors={errors} categories={categories} />
                        <TagsCard data={data} setData={setData} />
                        <Button type="submit" loading={processing} className="w-full">
                            <Save className="size-4" /> {isEdit ? 'Save changes' : 'Create article'}
                        </Button>
                    </div>
                </form>
            </Shell>
            {ConfirmDialog}
        </>
    );
}
