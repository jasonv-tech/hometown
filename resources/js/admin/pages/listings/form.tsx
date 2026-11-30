import type { ReactElement } from 'react';
import * as React from 'react';
import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Textarea } from '@/admin/ui/textarea';
import { Label } from '@/admin/ui/label';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { Checkbox } from '@/admin/ui/checkbox';
import { TextField } from '@/admin/patterns/text-field';

export interface ListingFormValues {
    company_id: number | '';
    title: string;
    description: string;
    price: string;
    is_sponsored: boolean;
}

export interface ListingFormProps {
    initial: ListingFormValues;
    companies: { id: number; name: string }[];
    action: string;
    method?: 'post' | 'put' | 'patch';
    submitLabel: string;
}

function CompanySelect({
    companies,
    value,
    error,
    onChange,
}: {
    companies: ListingFormProps['companies'];
    value: number | '';
    error: string | undefined;
    onChange: (id: number | '') => void;
}): ReactElement {
    return (
        <div>
            <Label htmlFor="company_id">Company</Label>
            <Select
                id="company_id"
                value={value}
                onChange={(e) => {
                    onChange(e.target.value ? Number(e.target.value) : '');
                }}
                className="w-full"
            >
                <option value="">Pick a company</option>
                {companies.map((c) => (
                    <option key={c.id} value={c.id}>
                        {c.name}
                    </option>
                ))}
            </Select>
            {error ? <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">{error}</p> : null}
        </div>
    );
}

const SAVE_OPTIONS = {
    preserveScroll: true,
    onSuccess: () => toast.success('Saved'),
    onError: () => toast.error('Review the fields and try again'),
};

function SponsoredField({ checked, onChange }: { checked: boolean; onChange: (on: boolean) => void }): ReactElement {
    return (
        <div className="flex items-center gap-2">
            <Checkbox
                id="is_sponsored"
                checked={checked}
                onChange={(e) => {
                    onChange(e.target.checked);
                }}
            />
            <Label htmlFor="is_sponsored" className="cursor-pointer text-sm font-normal">
                Sponsored listing
            </Label>
        </div>
    );
}

export function ListingForm({
    initial,
    companies,
    action,
    method = 'post',
    submitLabel,
}: ListingFormProps): ReactElement {
    const { data, setData, errors, processing, post, put, patch } = useForm<ListingFormValues>(initial);

    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        ({ post, put, patch })[method](action, SAVE_OPTIONS);
    };

    return (
        <form onSubmit={submit} className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card className="md:col-span-2">
                <CardHeader>
                    <CardTitle>Listing</CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <TextField
                        id="title"
                        label="Title"
                        className="md:col-span-2"
                        value={data.title}
                        error={errors.title}
                        onChange={(value) => {
                            setData('title', value);
                        }}
                    />
                    <CompanySelect
                        companies={companies}
                        value={data.company_id}
                        error={errors.company_id}
                        onChange={(id) => {
                            setData('company_id', id);
                        }}
                    />
                    <TextField
                        id="price"
                        label="Price (USD)"
                        type="number"
                        step="0.01"
                        min="0"
                        value={data.price}
                        error={errors.price}
                        onChange={(value) => {
                            setData('price', value);
                        }}
                    />
                    <div className="md:col-span-2">
                        <Label htmlFor="description">Description</Label>
                        <Textarea
                            id="description"
                            rows={4}
                            value={data.description}
                            onChange={(e) => {
                                setData('description', e.target.value);
                            }}
                        />
                    </div>
                    <SponsoredField
                        checked={data.is_sponsored}
                        onChange={(on) => {
                            setData('is_sponsored', on);
                        }}
                    />
                </CardContent>
            </Card>
            <div className="flex justify-end border-t border-[hsl(var(--v2-border))] pt-4 md:col-span-2">
                <Button type="submit" loading={processing}>
                    {submitLabel}
                </Button>
            </div>
        </form>
    );
}
