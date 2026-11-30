import type { LucideIcon } from 'lucide-react';

export interface NavItem {
    label: string;
    href: string;
    icon?: LucideIcon;
    badge?: string | number;
    active?: boolean;
}

export interface ApiResponse<T = unknown> {
    success: boolean;
    data?: T;
    message?: string;
    errors?: Record<string, string[]>;
}
