import type { ReactElement } from 'react';
import * as React from 'react';
import { QueryClientProvider } from '@tanstack/react-query';
import { Toaster } from 'sonner';
import { queryClient } from '@/admin/lib/query-client';
import { CommandPaletteProvider } from '@/admin/ui/command-palette';

export function AppProviders({ children }: { children: React.ReactNode }): ReactElement {
    return (
        <QueryClientProvider client={queryClient}>
            <CommandPaletteProvider>
                {children}
                <Toaster position="top-right" richColors closeButton theme="light" />
            </CommandPaletteProvider>
        </QueryClientProvider>
    );
}
