import type { ApiResponse } from '@/types/navigation';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';

type RequestOptions = Omit<RequestInit, 'body'> & {
    body?: unknown;
};

function headersFor(body: unknown, custom: HeadersInit | undefined): Record<string, string> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
        ...(custom as Record<string, string> | undefined),
    };
    if (body && !(body instanceof FormData)) headers['Content-Type'] = 'application/json';
    return headers;
}

function payloadOf(body: unknown): BodyInit | null {
    if (body instanceof FormData) return body;
    return body ? JSON.stringify(body) : null;
}

/** A failed answer, with the server's message and field errors when it sent them. */
async function failureOf<T>(response: Response): Promise<ApiResponse<T>> {
    const error = await readJsonOrNull<{ message?: string; errors?: Record<string, string[]> }>(response);
    return {
        success: false,
        message: error ? (error.message ?? `HTTP ${String(response.status)}`) : 'Request failed',
        ...(error?.errors ? { errors: error.errors } : {}),
    };
}

async function apiFetch<T = unknown>(url: string, options: RequestOptions = {}): Promise<ApiResponse<T>> {
    const { body, headers, ...rest } = options;
    let response: Response;
    try {
        response = await fetch(url, {
            credentials: 'same-origin',
            headers: headersFor(body, headers),
            body: payloadOf(body),
            ...rest,
        });
    } catch {
        // Network failure (offline, socket reset, abort). Return a failed result instead of throwing, so callers never
        // strand a spinner on a rejected fetch.
        return { success: false, message: 'We couldn’t reach the server. Check your connection and try again.' };
    }
    if (!response.ok) return failureOf<T>(response);
    return { success: true, data: ((await readJsonOrNull<T>(response)) ?? {}) as T };
}

export const api = {
    get: <T = unknown>(url: string): Promise<ApiResponse<T>> => apiFetch<T>(url, { method: 'GET' }),
    post: <T = unknown>(url: string, body?: unknown): Promise<ApiResponse<T>> =>
        apiFetch<T>(url, { method: 'POST', body }),
    put: <T = unknown>(url: string, body?: unknown): Promise<ApiResponse<T>> =>
        apiFetch<T>(url, { method: 'PUT', body }),
    patch: <T = unknown>(url: string, body?: unknown): Promise<ApiResponse<T>> =>
        apiFetch<T>(url, { method: 'PATCH', body }),
    delete: <T = unknown>(url: string): Promise<ApiResponse<T>> => apiFetch<T>(url, { method: 'DELETE' }),
};
