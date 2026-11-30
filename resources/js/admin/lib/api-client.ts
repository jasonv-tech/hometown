import axios, { type AxiosInstance } from 'axios';
import { csrfToken } from '@/lib/csrf';

export const api: AxiosInstance = axios.create({
    baseURL: '/',
    withCredentials: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

api.interceptors.request.use((config) => {
    const token = csrfToken();
    if (token) {
        config.headers['X-CSRF-TOKEN'] = token;
    }
    return config;
});

/** The server's own message for a failed request, or the fallback when it sent none. */
export function serverMessage(err: unknown, fallback: string): string {
    if (axios.isAxiosError<{ message?: string }>(err)) return err.response?.data.message ?? fallback;
    return fallback;
}
