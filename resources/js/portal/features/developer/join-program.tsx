import React from 'react';
import { ArrowRight, Code2, Coins, ExternalLink, Puzzle, TestTube2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type { Translate } from '@/portal/copy/use-copy';

const DOCS = 'https://developers.wfskills.com';
const INVITE = '/contact?subject=Developer%20program%20invite';

/** What an account outside the developer program sees on its pages: what the program is and how to get in. */
export function JoinProgram({ t }: { t: Translate }): React.ReactElement {
    const points = [
        { icon: Code2, text: t('program.point.build') },
        { icon: TestTube2, text: t('program.point.test') },
        { icon: Coins, text: t('program.point.paid') },
    ];
    return (
        <Card className="overflow-hidden">
            <div className="grid grid-cols-1 lg:grid-cols-[1.2fr_1fr]">
                <div className="p-6 sm:p-8">
                    <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary/20">
                        <Puzzle className="h-6 w-6 text-foreground" aria-hidden="true" />
                    </span>
                    <h2 className="mt-5 text-xl font-semibold tracking-tight">{t('program.title')}</h2>
                    <p className="mt-2 max-w-lg text-sm leading-6 text-muted-foreground">{t('program.body')}</p>
                    <div className="mt-6 flex flex-wrap gap-3">
                        <Button asChild>
                            <a href={INVITE}>
                                {t('program.invite')}
                                <ArrowRight aria-hidden="true" />
                            </a>
                        </Button>
                        <Button asChild variant="outline">
                            <a href={DOCS}>
                                {t('program.docs')}
                                <ExternalLink aria-hidden="true" />
                            </a>
                        </Button>
                    </div>
                </div>
                <ul className="space-y-4 border-t border-border bg-muted/40 p-6 sm:p-8 lg:border-t-0 lg:border-l">
                    {points.map(({ icon: Icon, text }) => (
                        <li key={text} className="flex gap-3 text-sm">
                            <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-border bg-card">
                                <Icon className="h-4 w-4 text-foreground" aria-hidden="true" />
                            </span>
                            <span className="pt-1.5 leading-6">{text}</span>
                        </li>
                    ))}
                </ul>
            </div>
        </Card>
    );
}
