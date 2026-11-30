import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import type { Translate } from '@/portal/copy/use-copy';

const link = 'font-medium text-foreground underline underline-offset-4 hover:decoration-2';

/** The first call to make, with a test key and a sandbox input, ready to copy: it sits inside the card of the latest calls. */
export function QuickstartCard({ host, t }: { host: string; t: Translate }): React.ReactElement {
    const [copied, setCopied] = useState(false);
    const command = `curl https://${host}/v1/estimates \\
  -H "Authorization: Bearer hw_test_<your_key>" \\
  -H "Idempotency-Key: $(uuidgen)" \\
  -H "Content-Type: application/json" \\
  -d '{"input": {"text": "sandbox:priced"}}'`;
    const copy = async (): Promise<void> => {
        await navigator.clipboard.writeText(command);
        setCopied(true);
    };

    return (
        <section aria-labelledby="quickstart-title" className="space-y-3">
            <h3 id="quickstart-title" className="text-sm font-semibold text-foreground">
                {t('quickstart.title')}
            </h3>
            <div className="relative">
                <pre className="overflow-x-auto rounded-md border border-border bg-muted px-3 py-2.5 pr-20 text-xs leading-relaxed text-foreground">
                    {command}
                </pre>
                <Button
                    size="sm"
                    variant="outline"
                    className="absolute top-2 right-2 h-7 bg-background"
                    onClick={() => void copy()}
                >
                    {copied ? t('secret.copied') : t('secret.copy')}
                </Button>
            </div>
            <p className="text-sm text-muted-foreground">
                {t('quickstart.body')}{' '}
                <a className={link} href="https://developers.wfskills.com/docs/quickstart">
                    {t('quickstart.link')}
                </a>
            </p>
            <p className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <a className={link} href="https://developers.wfskills.com/docs/sdks">
                    {t('quickstart.sdks')}
                </a>
                <a className={link} href={`https://${host}/openapi/postman.json`} download>
                    {t('quickstart.postman')}
                </a>
            </p>
        </section>
    );
}
