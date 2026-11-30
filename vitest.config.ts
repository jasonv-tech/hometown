import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
        },
    },
    test: {
        environment: 'jsdom',
        globals: true,
        include: ['tests/Vitest/**/*.{test,spec}.{ts,tsx}'],
        setupFiles: [],
        // The browser's zone is not the business's: pages must read America/Chicago on
        // their own (lib/formatters), and a test run in UTC is what shows when one does not.
        env: { TZ: 'UTC' },
        // A page test renders the whole page in jsdom: under 2 s alone, past 5 s with every file running at once.
        testTimeout: 20_000,
    },
});
