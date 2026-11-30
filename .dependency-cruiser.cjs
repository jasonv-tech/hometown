/** @type {import('dependency-cruiser').IConfiguration} */
module.exports = {
    forbidden: [
        {name: 'no-circular', severity: 'error', from: {}, to: {circular: true}},
        {name: 'no-orphans', severity: 'error', from: {orphan: true, pathNot: ['\\.d\\.ts$']}, to: {}},
        {name: 'not-to-unresolvable', severity: 'error', from: {}, to: {couldNotResolve: true}},
        {name: 'no-non-package-json', severity: 'error', from: {}, to: {dependencyTypes: ['npm-no-pkg', 'npm-unknown']}},
        {name: 'not-to-dev-dep', severity: 'error', from: {path: '^resources/js', pathNot: '\\.(spec|test)\\.(ts|tsx)$'}, to: {dependencyTypes: ['npm-dev'], dependencyTypesNot: ['type-only']}},
        {name: 'admin-stays-in-admin', severity: 'error', from: {path: '^resources/js/admin'}, to: {path: '^resources/js/(web|portal)'}},
        {name: 'web-stays-in-web', severity: 'error', from: {path: '^resources/js/web'}, to: {path: '^resources/js/(admin|portal)'}},
        {name: 'portal-stays-in-portal', severity: 'error', from: {path: '^resources/js/portal'}, to: {path: '^resources/js/(admin|web)'}},
        {name: 'nothing-imports-the-old-panel', severity: 'error', from: {path: '^resources/js/(admin|web)/'}, to: {path: '^resources/js/pages/'}},
        {name: 'features-stay-apart', severity: 'error', from: {path: '^resources/js/([^/]+)/features/([^/]+)/'}, to: {path: '^resources/js/$1/features/', pathNot: '^resources/js/$1/features/$2/'}},
    ],
    options: {
        doNotFollow: {path: 'node_modules'},
        tsPreCompilationDeps: true,
        tsConfig: {fileName: 'tsconfig.json'},
        enhancedResolveOptions: {exportsFields: ['exports'], conditionNames: ['import', 'require', 'node', 'default', 'types'], extensions: ['.ts', '.tsx', '.js', '.json']},
    },
};
