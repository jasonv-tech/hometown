import { api } from '@/admin/lib/api-client';
import type { CustomerLookup, Quote, CopilotObjection, CopilotScript } from './types';

export const callsApi = {
    async lookup(phone_e164: string): Promise<CustomerLookup> {
        const { data } = await api.post<CustomerLookup>('/dashboard/v2/api/calls/lookup-customer', {
            phone_e164,
        });
        return data;
    },
    async lookupById(user_id: number): Promise<CustomerLookup> {
        const { data } = await api.post<CustomerLookup>('/dashboard/v2/api/calls/lookup-customer', {
            user_id,
        });
        return data;
    },
    async searchCustomers(q: string): Promise<
        {
            id: number;
            first_name: string | null;
            last_name: string | null;
            email: string | null;
            phone: string | null;
            label: string;
        }[]
    > {
        const { data } = await api.get<{
            data: {
                id: number;
                first_name: string | null;
                last_name: string | null;
                email: string | null;
                phone: string | null;
                label: string;
            }[];
        }>('/dashboard/v2/api/calls/search-customers', { params: { q } });
        return data.data;
    },
    async quote(input: {
        zipcode: string;
        service_type: string;
        description?: string | null | undefined;
        slot_count?: number | undefined;
        preferred_company_id?: number | null | undefined;
    }): Promise<Quote> {
        const { data } = await api.post<Quote>('/dashboard/v2/api/calls/quote', input);
        return data;
    },
    async validateSlot(input: {
        listing_id?: number | null;
        package_id?: number | null;
        start: string;
        duration_minutes?: number;
    }): Promise<{ valid: boolean }> {
        const { data } = await api.post<{ valid: boolean }>('/dashboard/v2/api/calls/validate-slot', input);
        return data;
    },
    async commit(payload: Record<string, unknown>): Promise<{
        appointment: { id: number; scheduled_at: string; listing_id: number | null; company_id: number | null };
    }> {
        const { data } = await api.post<{
            appointment: { id: number; scheduled_at: string; listing_id: number | null; company_id: number | null };
        }>('/dashboard/v2/api/calls/commit', payload);
        return data;
    },
    async saveDraft(data: Record<string, unknown>): Promise<{ id: number }> {
        const response = await api.post<{ data: { id: number } }>('/dashboard/v2/api/calls/drafts', data);
        return response.data.data;
    },
    async updateDraft(id: number, data: Record<string, unknown>): Promise<{ id: number }> {
        const response = await api.patch<{ data: { id: number } }>(
            `/dashboard/v2/api/calls/drafts/${String(id)}`,
            data,
        );
        return response.data.data;
    },
    async discardDraft(id: number, reason?: string): Promise<void> {
        await api.delete(`/dashboard/v2/api/calls/drafts/${String(id)}`, { data: { reason } });
    },
    async copilotScripts(snapshot: Record<string, unknown>): Promise<CopilotScript[]> {
        const { data } = await api.post<{ scripts: CopilotScript[] }>('/dashboard/v2/api/calls/copilot', {
            snapshot,
            mode: 'scripts',
        });
        return data.scripts;
    },
    async copilotObjections(snapshot: Record<string, unknown>): Promise<CopilotObjection[]> {
        const { data } = await api.post<{ objections: CopilotObjection[] }>('/dashboard/v2/api/calls/copilot', {
            snapshot,
            mode: 'objections',
        });
        return data.objections;
    },
    async copilotAsk(snapshot: Record<string, unknown>, question: string): Promise<string> {
        const { data } = await api.post<{ answer: string }>('/dashboard/v2/api/calls/copilot', {
            snapshot,
            mode: 'ask',
            question,
        });
        return data.answer;
    },
};
