import js from '@eslint/js';
import comments from '@eslint-community/eslint-plugin-eslint-comments/configs';
import eslintReact from '@eslint-react/eslint-plugin';
import prettierConfig from 'eslint-config-prettier';
import jsxA11y from 'eslint-plugin-jsx-a11y';
import reactHooks from 'eslint-plugin-react-hooks';
import { defineConfig } from 'eslint/config';
import tseslint from 'typescript-eslint';

export default defineConfig(
    {
        ignores: [
            'public/**',
            'vendor/**',
            'node_modules/**',
            // The documentation site: generated pages and its own dependencies.
            'docs-site/node_modules/**',
            'docs-site/build/**',
            'docs-site/.docusaurus/**',
            'docs-site/reference/**',
            'docs-site/static/**',
            'docs-site/.lighthouseci/**',
            // Build glue in CommonJS or plain Node, outside the TypeScript project; ci.sh docs runs them.
            'docs-site/babel.config.js',
            'docs-site/sidebars-reference.ts',
            'scripts/docs/*.mjs',
            'scripts/sdks/*.mjs',
            // k6 runs this, not Node: it has k6's own globals and modules.
            'scripts/k6/*.js',
            // Each SDK is its own package and lints itself with its own config (sdks/typescript).
            'sdks/**',
            'storage/**',
            'bootstrap/cache/**',
            'scripts/quality/tools/**',
            'tests/js/**',
            '**/*.cjs',
        ],
    },
    js.configs.recommended,
    tseslint.configs.strictTypeChecked,
    tseslint.configs.stylisticTypeChecked,
    {
        languageOptions: {
            parserOptions: {
                projectService: true,
                tsconfigRootDir: import.meta.dirname,
            },
        },
    },
    eslintReact.configs['recommended-type-checked'],
    reactHooks.configs.flat.recommended,
    jsxA11y.flatConfigs.strict,
    comments.recommended,
    {
        linterOptions: { reportUnusedDisableDirectives: 'error', reportUnusedInlineConfigs: 'error' },
        rules: {
            '@eslint-community/eslint-comments/require-description': 'error',
            '@eslint-community/eslint-comments/no-unlimited-disable': 'error',
            'no-warning-comments': ['error', { terms: ['todo', 'fixme', 'xxx', 'hack'], location: 'anywhere' }],
            'no-console': 'error',
            '@typescript-eslint/no-unused-vars': [
                'error',
                { args: 'all', caughtErrors: 'all', ignoreRestSiblings: false },
            ],
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/switch-exhaustiveness-check': 'error',
            '@typescript-eslint/explicit-module-boundary-types': 'error',
            // "||" stays for strings, numbers and booleans: an empty name or a zero falls back on purpose.
            '@typescript-eslint/prefer-nullish-coalescing': [
                'error',
                { ignorePrimitives: { string: true, number: true, boolean: true, bigint: true } },
            ],
            complexity: ['error', 10],
            'max-depth': ['error', 3],
            'max-params': ['error', 4],
            'max-nested-callbacks': ['error', 3],
            'max-lines': ['error', { max: 300, skipBlankLines: true, skipComments: true }],
            'max-lines-per-function': ['error', { max: 80, skipBlankLines: true, skipComments: true }],
        },
    },
    prettierConfig,
);
