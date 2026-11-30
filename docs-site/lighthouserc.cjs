// Lighthouse CI for developers.wfskills.com: every category at 90 or more on the pages a reader opens
// first, against the built site served locally (scripts/quality/ci.sh docs).
module.exports = {
  ci: {
    collect: {
      url: [
        'http://127.0.0.1:3333/',
        'http://127.0.0.1:3333/docs/quickstart',
        'http://127.0.0.1:3333/docs/errors',
        'http://127.0.0.1:3333/docs/reference/create-estimate',
        'http://127.0.0.1:3333/es/docs/quickstart',
      ],
      numberOfRuns: 1,
      settings: { preset: 'desktop', chromeFlags: '--headless=new --no-sandbox' },
    },
    assert: {
      assertions: {
        'categories:performance': ['error', { minScore: 0.9 }],
        'categories:accessibility': ['error', { minScore: 0.9 }],
        'categories:best-practices': ['error', { minScore: 0.9 }],
        'categories:seo': ['error', { minScore: 0.9 }],
      },
    },
    upload: { target: 'filesystem', outputDir: '.lighthouseci' },
  },
};
