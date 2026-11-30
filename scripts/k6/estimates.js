// Load test of POST /v1/estimates (E3 B13): a steady RATE per minute for DURATION from one tenant,
// round-robin over its live KEYS. Run with PLATFORM_STUB_MODEL=true on the target: no model is called.
// k6 run -e BASE_URL=https://api.example/v1 -e KEYS=hw_live_a,hw_live_b scripts/k6/estimates.js
import http from 'k6/http';
import { check } from 'k6';
import { Counter } from 'k6/metrics';

const baseUrl = __ENV.BASE_URL;
const keys = (__ENV.KEYS ?? '').split(',').filter((key) => key !== '');
const perMinute = Number(__ENV.RATE ?? 600);

const serverErrors = new Counter('server_errors');
const rateLimited = new Counter('rate_limited');

export const options = {
  scenarios: {
    estimates: {
      executor: 'constant-arrival-rate',
      rate: perMinute,
      timeUnit: '1m',
      duration: __ENV.DURATION ?? '10m',
      preAllocatedVUs: 20,
      maxVUs: 80,
    },
  },
  thresholds: {
    server_errors: ['count==0'],
    'http_req_duration{status:200}': ['p(95)<2000'],
    checks: ['rate>0.99'],
  },
  summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'p(99)', 'max'],
};

export function setup() {
  if (!baseUrl || keys.length === 0) {
    throw new Error('Set BASE_URL and KEYS (live keys of one test tenant, comma separated).');
  }
}

export default function estimate() {
  const key = keys[__ITER % keys.length];
  const response = http.post(`${baseUrl}/estimates`, JSON.stringify({ input: { text: 'Install 100 feet of wood privacy fence' } }), {
    headers: {
      Authorization: `Bearer ${key}`,
      'Content-Type': 'application/json',
      'Idempotency-Key': crypto.randomUUID(),
    },
    tags: { name: 'POST /v1/estimates' },
  });
  if (response.status >= 500) serverErrors.add(1);
  if (response.status === 429) rateLimited.add(1);
  check(response, { 'priced or rate limited': (r) => (r.status === 200 && r.json('status') === 'priced') || r.status === 429 });
}

export function handleSummary(data) {
  const out = __ENV.SUMMARY ?? 'k6-summary.json';
  return { [out]: JSON.stringify(data, null, 2), stdout: textSummary(data) };
}

function textSummary(data) {
  const metric = (name, stat) => data.metrics[name]?.values?.[stat] ?? 0;
  return [
    `requests: ${metric('http_reqs', 'count')}, 5xx: ${metric('server_errors', 'count')}, 429: ${metric('rate_limited', 'count')}`,
    `duration p95: ${metric('http_req_duration', 'p(95)').toFixed(0)} ms, p99: ${metric('http_req_duration', 'p(99)').toFixed(0)} ms`,
    `checks passed: ${(metric('checks', 'rate') * 100).toFixed(2)} %`,
    '',
  ].join('\n');
}
