import type { ComponentType } from 'react';

/**
 * Tabler-compatible icon component shape (also matches lucide-react icons since
 * both export forwardRef'd components that take SVG props).
 */
type NavIcon = ComponentType<{
    className?: string | undefined;
    size?: string | number;
    stroke?: string | number;
}>;

export interface NavItem {
    label: string;
    href: string;
    page: string;
    icon: NavIcon;
}

export interface NavGroup {
    label: string;
    items: NavItem[];
}
