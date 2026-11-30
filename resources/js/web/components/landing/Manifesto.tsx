import type { ReactElement } from 'react';
import { Reveal } from '@/components/shared/Reveal';

export function Manifesto(): ReactElement {
    return (
        <section className="py-24 sm:py-28" aria-labelledby="manifesto-title">
            <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <p className="text-center text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                        Our manifesto
                    </p>
                </Reveal>

                <Reveal delay={80}>
                    <h2
                        id="manifesto-title"
                        className="mx-auto mt-5 max-w-3xl text-center text-2xl font-semibold tracking-tight text-foreground sm:text-3xl md:text-4xl md:leading-[1.15]"
                    >
                        We&rsquo;re building a network where solo home-service pros help each other succeed.
                    </h2>
                </Reveal>

                <Reveal delay={180}>
                    <div className="mx-auto mt-10 max-w-2xl rounded-3xl border border-border bg-card/40 p-8 text-left sm:p-10">
                        <div className="space-y-5 text-base leading-8 text-muted-foreground sm:leading-9">
                            <p>
                                Most business software is built for companies with a dispatcher and a fleet of trucks.
                                Lead sites charge for calls that go nowhere. A pro who works alone ends up paying for
                                both, and answering the phone between jobs.
                            </p>
                            <p>
                                Hometown Workforce answers your customers, prices the job and puts it on your calendar
                                while you work. Quotes, invoices and customers live in the same place. When you have
                                more work than you can take, you pass it to a pro nearby, for the commission you agree
                                on.
                            </p>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
