import { formatPhone } from '@/lib/formatters';
import type { Company } from './types';

export interface CompanyFields {
    name: string;
    service_area: string;
    service_radius_km: string;
    hourly_rate: string;
    tax_id: string;
    business_phone: string;
    business_email: string;
    website: string;
    business_address: string;
    invoice_footer: string;
    brand_color: string;
}

export type SetField = (key: keyof CompanyFields, value: string) => void;

const text = (value: string | null | undefined): string => value ?? '';

/** The form as the business stands, or blank with 25 km and $75 an hour for a new one. */
export function fieldsOf(company: Company | null): CompanyFields {
    const c: Partial<Company> = company ?? {};
    return {
        name: text(c.name),
        service_area: text(c.service_area),
        service_radius_km: String(c.service_radius_km ?? '25'),
        hourly_rate: String(c.hourly_rate ?? '75'),
        tax_id: text(c.tax_id),
        business_phone: formatPhone(c.business_phone),
        business_email: text(c.business_email),
        website: text(c.website),
        business_address: text(c.business_address),
        invoice_footer: text(c.invoice_footer),
        brand_color: text(c.brand_color),
    };
}

const OPTIONAL = [
    'tax_id',
    'business_phone',
    'business_email',
    'website',
    'business_address',
    'invoice_footer',
    'brand_color',
] as const;

/** What the server takes: numbers as numbers, and an empty optional field as null. */
export function payloadOf(form: CompanyFields, specialties: number[]): Record<string, unknown> {
    const optional = Object.fromEntries(OPTIONAL.map((key) => [key, form[key] || null]));
    return {
        name: form.name,
        service_area: form.service_area,
        service_radius_km: Number(form.service_radius_km),
        hourly_rate: Number(form.hourly_rate),
        ...optional,
        specialties,
    };
}
