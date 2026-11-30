import type { ReactElement } from 'react';
import { TRADES } from '@/web/data/tradesData';
import { Reveal } from '@/components/shared/Reveal';

export function TradesGrid(): ReactElement {
    return (
        <section className="py-20 sm:py-24" aria-labelledby="trades-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                            Built for these trades
                        </p>
                        <h2
                            id="trades-title"
                            className="mt-4 text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            Trades on Hometown Workforce
                        </h2>
                        <p className="mt-4 text-lg text-muted-foreground">
                            From a one-person plumbing shop to a one-truck HVAC business. These are the trades you can
                            list today.
                        </p>
                    </div>
                </Reveal>

                <div className="mt-14 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7">
                    {TRADES.map((trade, i) => (
                        <Reveal key={trade.name} delay={Math.min(i * 30, 240)}>
                            <div className="group flex h-full flex-col items-center justify-start rounded-2xl border border-border bg-card px-3 py-5 text-center transition-colors hover:border-foreground/30">
                                <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-foreground/5 text-foreground transition-colors group-hover:bg-foreground group-hover:text-background">
                                    <trade.icon className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <p className="mt-3 text-sm font-semibold text-foreground">{trade.name}</p>
                                {trade.blurb && (
                                    <p className="mt-1 text-xs leading-snug text-muted-foreground">{trade.blurb}</p>
                                )}
                            </div>
                        </Reveal>
                    ))}
                </div>

                <Reveal delay={240}>
                    <p className="mt-10 text-center text-sm text-muted-foreground">
                        Don’t see your trade?{' '}
                        <a href="/contact" className="font-semibold text-foreground underline underline-offset-4">
                            Tell us
                        </a>{' '}
                        which one.
                    </p>
                </Reveal>
            </div>
        </section>
    );
}
