import crypto from 'node:crypto';
import http from 'node:http';
import type { AddressInfo } from 'node:net';

/**
 * A webhook receiver on 127.0.0.1 for the local walk. It checks every delivery in the four steps of the
 * webhooks guide, with each secret it was given, and keeps what arrived so a test can wait for an event.
 */

export interface Delivery {
    raw: string;
    body: { id: string; type: string; data: { object: Record<string, unknown> } } & Record<string, unknown>;
    eventId: string;
    version: string;
    signature: string;
    /** The secrets, of those given to the receiver, whose signature matched. */
    verifiedWith: string[];
}

function parseSignatureHeader(header: string): { timestamp: number | null; signatures: string[] } {
    let timestamp: number | null = null;
    const signatures: string[] = [];
    for (const part of header.split(',')) {
        const [key, value = ''] = part.trim().split('=', 2);
        if (key === 't' && /^\d+$/.test(value)) timestamp = Number(value);
        else if (key === 'v1' && value !== '') signatures.push(value);
    }
    return { timestamp, signatures };
}

/** The four steps of the guide: split the header, rebuild "t.body", HMAC it, then compare in constant time and bound t. */
export function verifyHometownSignature(
    rawBody: string,
    header: string,
    secret: string,
    toleranceSeconds = 300,
): boolean {
    const { timestamp, signatures } = parseSignatureHeader(header);
    if (timestamp === null || Math.abs(Date.now() / 1000 - timestamp) > toleranceSeconds) return false;

    const expected = Buffer.from(
        crypto
            .createHmac('sha256', secret)
            .update(`${String(timestamp)}.${rawBody}`)
            .digest('hex'),
    );
    return signatures.some((signature) => {
        const given = Buffer.from(signature);
        return given.length === expected.length && crypto.timingSafeEqual(given, expected);
    });
}

export class WebhookReceiver {
    readonly deliveries: Delivery[] = [];
    /** What the receiver answers to a POST. */
    status = 200;
    private readonly secrets = new Set<string>();
    private server: http.Server | null = null;

    trust(secret: string): void {
        this.secrets.add(secret);
    }

    async start(): Promise<string> {
        this.server = http.createServer((req, res) => {
            if (req.method !== 'POST') {
                res.writeHead(405).end();
                return;
            }
            const chunks: Buffer[] = [];
            req.on('data', (chunk: Buffer) => {
                chunks.push(chunk);
            });
            req.on('end', () => {
                const raw = Buffer.concat(chunks).toString('utf8');
                const signature = String(req.headers['hometown-signature'] ?? '');
                this.deliveries.push({
                    raw,
                    body: JSON.parse(raw) as Delivery['body'],
                    eventId: String(req.headers['hometown-event-id'] ?? ''),
                    version: String(req.headers['hometown-version'] ?? ''),
                    signature,
                    verifiedWith: [...this.secrets].filter((secret) => verifyHometownSignature(raw, signature, secret)),
                });
                res.writeHead(this.status, { 'Content-Type': 'text/plain' }).end(
                    this.status < 300 ? 'ok' : 'failing on purpose',
                );
            });
        });
        const server = this.server;
        await new Promise<void>((resolve) => {
            server.listen(0, '127.0.0.1', resolve);
        });
        const { port } = server.address() as AddressInfo;
        return `http://127.0.0.1:${String(port)}/hooks/hometown`;
    }

    async stop(): Promise<void> {
        const server = this.server;
        await new Promise<void>((resolve) => {
            if (server)
                server.close(() => {
                    resolve();
                });
            else resolve();
        });
    }

    /** The first delivery, from now on or already here, that matches; fails after timeoutMs. */
    async waitFor(match: (d: Delivery) => boolean, timeoutMs = 5_000): Promise<Delivery> {
        const deadline = Date.now() + timeoutMs;
        while (Date.now() < deadline) {
            const found = this.deliveries.find(match);
            if (found) return found;
            await new Promise((resolve) => {
                setTimeout(resolve, 50);
            });
        }
        const got = this.deliveries.map((d) => d.body.type).join(', ');
        throw new Error(`no matching delivery within ${String(timeoutMs)} ms; got ${got === '' ? 'none' : got}`);
    }
}
