import type { ReactElement } from 'react';
import {
    ArrowRight,
    ArrowUpRight,
    Bot,
    Briefcase,
    Calculator,
    ClipboardList,
    FileSearch,
    Globe,
    Building2,
    PlugZap,
    Smartphone,
    Store,
    Wrench,
} from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import {
    DEVELOPER_DOCS,
    DeveloperHero,
    HowPluginsShip,
    OpenForDevelopers,
    startBuilding,
} from '@/web/components/store/StoreDevelopers';
import type { DevelopersData } from '@/web/components/store/types';

const CAN_DO = [
    { icon: Calculator, title: 'Calculate', text: 'Turn measurements and job information into useful calculations.' },
    { icon: ClipboardList, title: 'Estimate', text: 'Generate labor, materials, pricing, and customer-ready estimates.' },
    { icon: FileSearch, title: 'Analyze', text: 'Use photos, documents, and property data to identify what needs to be done.' },
    { icon: Bot, title: 'Automate', text: 'Use AI and workflows to eliminate repetitive administrative work.' },
    { icon: Briefcase, title: 'Manage', text: 'Build tools for properties, equipment, projects, and portfolios.' },
    { icon: PlugZap, title: 'Integrate', text: 'Connect software, suppliers, data providers, and business platforms.' },
    { icon: Store, title: 'Enable a Service', text: 'Introduce a new consumer-bookable service to the marketplace.' },
    { icon: Wrench, title: 'Create a Business', text: 'Package everything someone needs to start earning independently.' },
];

const SYSTEMS = [
    'Customers',
    'Services & Jobs',
    'Messaging',
    'Photos & Files',
    'Estimates',
    'Scheduling',
    'Materials',
    'Payments',
    'Marketplace',
    'Reviews',
];

/** What Hometown already connects to, said the way each one is used: no partnership is implied. */
const WORKS_WITH = [
    { name: 'Stripe', text: 'Card payments, subscriptions and developer payouts.' },
    { name: 'Google', text: 'Reviews, maps, travel time and calendar sync.' },
    { name: 'OpenAI', text: 'The AI that prices a job from a photo and answers customers.' },
    { name: "Home Depot and Lowe's prices", text: 'Live retail prices for the materials in an estimate.' },
];

/** Partnerships Hometown would like to build, open for a company to propose. */
const CONCEPTS = [
    { name: 'Business banking', text: 'An account for the business, opened from the app, with jobs and payments side by side.' },
    { name: 'Business credit', text: 'Credit building and financing readiness for a pro’s first years.' },
    { name: 'Supply houses', text: 'Order the materials of an estimate from the supplier, with the pro’s pricing.' },
    { name: 'Accounting', text: 'Customers, invoices and expenses kept in step with the pro’s books.' },
];

/**
 * Every module of Hometown as the directory of a breaker panel: a breaker that is on can be used by a plugin today
 * through the Business API; one that is off is changed in the open code. Each says what it is in the web app and in
 * the mobile app, and one thing to build on it. Jason, 11 and 18 Nov: a clear list of what developers can change.
 */
const MODULES = [
    { name: 'Texts and Homie', on: true, web: 'Message inbox; Homie replies, prices and books the job', app: 'Messages tab, Send text, the AI switch per conversation', build: 'Follow up on old leads, or translate a customer’s texts.' },
    { name: 'Calls and the business line', on: false, web: 'Business line settings', app: 'The business number on the home and in settings', build: 'An AI receptionist that answers the phone and books the job.', request: 'ai-phone-receptionist' },
    { name: 'Booking chat', on: true, web: 'The chat on myhomet.com that prices and books a job', app: 'Booking from the customer side of the app', build: 'A booking flow for one trade, with its own questions.' },
    { name: 'Customers', on: true, web: 'Customer list and history', app: 'Customers, with their jobs and texts', build: 'A warranty tracker that reminds the customer.' },
    { name: 'Jobs and punch lists', on: true, web: 'Projects and quick scheduling', app: 'New job, punch list from a photo, How To guide', build: 'Checklists for an inspection or a move-out.' },
    { name: 'Estimates and pricing', on: true, web: 'Quotes and the calculator', app: 'Quotes, Snap (price from a photo), materials', build: 'An estimator for one trade: fences, gutters, solar.' },
    { name: 'Invoices and payments', on: true, web: 'Invoices, payments and payouts', app: 'Invoices with PDF, share and send', build: 'QuickBooks sync, or financing at checkout.' },
    { name: 'Scheduling', on: true, web: 'Calendar, availability, blocked-off time', app: 'Schedule tab, drive time, week view', build: 'Plan a crew’s day around drive time.' },
    { name: 'Photos and files', on: true, web: 'Job photos and documents', app: 'Camera, job photos, before and after', build: 'See it in place: the new ceiling fan in the customer’s photo.', request: 'see-it-in-place' },
    { name: 'Your plugin’s own data', on: true, web: 'Records your plugin keeps, and webhooks to your server', app: 'The same records, on the pro’s phone', build: 'Anything that has to remember its own state.' },
    { name: 'Receipts, mileage and earnings', on: false, web: 'Earnings and reports', app: 'Receipt scanner, mileage log, earnings', build: 'Tax-ready exports for an accountant.' },
    { name: 'Prospects', on: false, web: 'Leads', app: 'Find businesses by trade and area', build: 'Door-to-door routes for a neighborhood.' },
    { name: 'Social and reviews', on: false, web: 'Reviews and Google reviews', app: 'Social feed, posts and connections', build: 'Ask for a review the day a job is paid.' },
    { name: 'Referrals between pros', on: false, web: 'Invites and referral payments', app: 'Pass a job to a pro you trust', build: 'A crew network that splits a big job.' },
] as const;

/** The big apps the back end already runs; each needs a front end and a developer. */
const WORK_ORDERS = [
    { title: 'AI phone receptionist', status: 'Homie ready · calls next', on: ['Texts and Homie', 'Calls', 'Scheduling'], does: 'Answers the business line the way Homie answers texts: hears the job, prices it and books a time the pro has open.', needs: 'A voice front end on the business line.', request: 'ai-phone-receptionist' },
    { title: 'See it in place', status: 'Back end ready', on: ['Photos', 'Estimates', 'Booking chat'], does: 'The customer photographs the old ceiling fan or flower bed and sees the new ones in place, each with its price and a booking.', needs: 'The image model that places them.', request: 'see-it-in-place' },
    { title: 'A business in a box', status: '4 in the store', on: ['Jobs', 'Estimates', 'Texts'], does: 'Trades, rates, hours, punch lists and messages for one kind of business, set up in one tap. Four are already in the store.', needs: 'The setup for your trade.' },
    { title: 'Books and financing', status: 'Back end ready', on: ['Invoices and payments', 'Customers'], does: 'Invoices and expenses kept in step with QuickBooks, or financing offered to the customer at checkout.', needs: 'The connector to the books or the lender.' },
] as const;

/** A breaker in the panel: the handle up and gold when it is on, down and grey when it is off. */
function Breaker({ on }: { on: boolean }): ReactElement {
    return (
        <span aria-hidden="true" className="relative mt-0.5 flex h-10 w-6 shrink-0 flex-col rounded-[4px] border-2 border-foreground bg-background p-[3px]">
            <span className={on ? 'h-1/2 rounded-[2px] bg-primary ring-1 ring-foreground' : 'mt-auto h-1/2 rounded-[2px] bg-muted-foreground'} />
        </span>
    );
}

function PanelRow({ module }: { module: (typeof MODULES)[number] }): ReactElement {
    return (
        <li className="flex gap-4 border-b border-dashed border-foreground/25 py-5 last:border-b-0">
            <Breaker on={module.on} />
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <p className="font-semibold">{module.name}</p>
                    <p className="font-mono text-[11px] font-semibold tracking-[0.14em] uppercase">
                        {module.on ? 'On · plugin API' : 'Off · in the code'}
                    </p>
                </div>
                <dl className="mt-2 grid grid-cols-[3.25rem_1fr] gap-x-3 gap-y-1 text-sm leading-6">
                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] text-muted-foreground uppercase">Web</dt>
                    <dd className="text-muted-foreground">{module.web}</dd>
                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] text-muted-foreground uppercase">App</dt>
                    <dd className="text-muted-foreground">{module.app}</dd>
                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] uppercase">Build</dt>
                    <dd>
                        {module.build}
                        {'request' in module ? (
                            <>
                                {' '}
                                <a href={`/requests/${module.request}`} className="font-semibold underline decoration-primary decoration-2 underline-offset-4 hover:decoration-foreground">
                                    See the request
                                </a>
                            </>
                        ) : null}
                    </dd>
                </dl>
            </div>
        </li>
    );
}

function PanelDirectory(): ReactElement {
    const on = MODULES.filter((module) => module.on).length;
    const half = Math.ceil(MODULES.length / 2);
    return (
        <section id="what-you-can-build" className="scroll-mt-20 py-24" aria-labelledby="panel-title">
            <div id="modules" className="mx-auto max-w-7xl scroll-mt-20 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
                    <div>
                        <p className="font-mono text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">Every module</p>
                        <h2 id="panel-title" className="mt-4 max-w-3xl text-3xl font-semibold tracking-tight [text-wrap:balance] sm:text-5xl">
                            Every part of Hometown, and how you wire into it.
                        </h2>
                        <p className="mt-4 max-w-2xl text-lg leading-8 text-muted-foreground">
                            The web app and the mobile app are open source, so every module here can be changed in the code. A breaker
                            that is on can also be used by a plugin today, through the Business API.
                        </p>
                    </div>
                    <dl className="flex gap-6 font-mono text-xs tracking-[0.12em] uppercase lg:pb-2">
                        <div className="flex items-center gap-3">
                            <Breaker on />
                            <div>
                                <dt className="font-semibold">On</dt>
                                <dd className="text-muted-foreground">{on} plugin API</dd>
                            </div>
                        </div>
                        <div className="flex items-center gap-3">
                            <Breaker on={false} />
                            <div>
                                <dt className="font-semibold">Off</dt>
                                <dd className="text-muted-foreground">{MODULES.length - on} in the code</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <div className="mt-12 rounded-md border-2 border-foreground bg-muted">
                    <div className="flex items-center justify-between gap-4 border-b-2 border-foreground bg-foreground px-5 py-3 font-mono text-[11px] font-semibold tracking-[0.18em] text-background uppercase">
                        <span>
                            <span className="hidden sm:inline">Hometown · </span>Panel directory
                        </span>
                        <span>{MODULES.length} modules</span>
                    </div>
                    <div className="grid lg:grid-cols-2">
                        {[MODULES.slice(0, half), MODULES.slice(half)].map((column, i) => (
                            <ul
                                key={i}
                                className={
                                    i === 0
                                        ? 'bg-background px-5 sm:px-7 lg:border-r-[6px] lg:border-foreground'
                                        : 'border-t-2 border-foreground bg-background px-5 sm:px-7 lg:border-t-0'
                                }
                            >
                                {column.map((module) => (
                                    <PanelRow key={module.name} module={module} />
                                ))}
                            </ul>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}

/** The big apps as work orders: what each is built on, what it does, and the one thing it still needs. */
function WorkOrders(): ReactElement {
    return (
        <section id="big-apps" className="scroll-mt-20 border-y-2 border-foreground bg-muted py-24" aria-labelledby="orders-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p className="font-mono text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">Open work orders</p>
                <h2 id="orders-title" className="mt-4 max-w-3xl text-3xl font-semibold tracking-tight [text-wrap:balance] sm:text-5xl">
                    Big apps the back end already runs.
                </h2>
                <p className="mt-4 max-w-2xl text-lg leading-8 text-muted-foreground">
                    Each one stands on modules that already work. What is left is the part a developer builds.
                </p>
                <ol className="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2">
                    {WORK_ORDERS.map((order) => (
                        <li key={order.title} className="flex flex-col rounded-md border-2 border-foreground bg-background">
                            <div className="flex items-center justify-between gap-3 border-b-2 border-foreground px-5 py-3">
                                <p className="font-mono text-[11px] font-semibold tracking-[0.18em] uppercase">Work order</p>
                                <p className="rounded-sm bg-primary px-2 py-0.5 font-mono text-[11px] font-semibold tracking-[0.12em] text-primary-foreground uppercase">
                                    {order.status}
                                </p>
                            </div>
                            <div className="flex flex-1 flex-col px-5 pt-5 pb-6">
                                <h3 className="text-2xl font-semibold tracking-tight">{order.title}</h3>
                                <dl className="mt-5 grid flex-1 grid-cols-[5.5rem_1fr] gap-x-4 gap-y-3 text-sm leading-6">
                                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] text-muted-foreground uppercase">Built on</dt>
                                    <dd className="flex flex-wrap gap-1.5">
                                        {order.on.map((part) => (
                                            <span key={part} className="rounded-sm border border-foreground px-1.5 text-xs leading-5 font-medium">
                                                {part}
                                            </span>
                                        ))}
                                    </dd>
                                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] text-muted-foreground uppercase">Does</dt>
                                    <dd>{order.does}</dd>
                                    <dt className="font-mono text-[11px] leading-6 tracking-[0.14em] text-muted-foreground uppercase">Needs</dt>
                                    <dd className="font-semibold">{order.needs}</dd>
                                </dl>
                                {'request' in order ? (
                                    <a
                                        href={`/requests/${order.request}`}
                                        className="mt-6 inline-flex items-center gap-2 self-start border-b-2 border-primary pb-0.5 text-sm font-semibold hover:border-foreground"
                                    >
                                        See who wants it
                                        <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                    </a>
                                ) : null}
                            </div>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}

const PARTNERSHIP = '/contact?subject=Partnership%20concept';

/** Two platforms, one ecosystem: tools for the pros who do the work, and for the people who hire them. */
function TwoPlatforms({ data }: { data: DevelopersData }): ReactElement {
    const webappIdeas = data.webapp.flatMap((side) => side.ideas).slice(0, 4);
    const sides = [
        {
            icon: Smartphone,
            title: 'Pro App Plugins',
            text: 'Build tools for people performing the work: estimators, calculators, AI assistants, scheduling systems, trade workflows, integrations, and Business-in-a-Box packages.',
            examples: ['Roof Analyzer', 'Fence Estimator', 'Mobile Mechanic', 'Route Optimizer', 'Mileage Tracker'],
            cta: 'Build for pros',
            href: '#requested',
        },
        {
            icon: Globe,
            title: 'Webapp Plugins',
            text: 'Build tools for homeowners, property managers, landlords, realtors, investors, facility managers, inspectors, HOAs, and other organizations.',
            examples: webappIdeas,
            cta: 'Build for the webapp',
            href: '/store?side=webapp#catalog',
        },
    ];
    return (
        <section id="webapp" className="scroll-mt-20 py-24" aria-labelledby="platforms-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                        Two platforms. One ecosystem.
                    </p>
                    <h2 id="platforms-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">
                        Build for either side, or connect both.
                    </h2>
                </Reveal>
                <div className="mt-12 grid grid-cols-1 gap-5 lg:grid-cols-2">
                    {sides.map(({ icon: Icon, title, text, examples, cta, href }, i) => (
                        <Reveal key={title} delay={i * 100}>
                            <article className="flex h-full flex-col rounded-3xl border border-border bg-card p-8">
                                <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary">
                                    <Icon className="h-6 w-6 text-foreground" aria-hidden="true" />
                                </span>
                                <h3 className="mt-6 text-2xl font-semibold tracking-tight">{title}</h3>
                                <p className="mt-3 flex-1 text-base leading-7 text-muted-foreground">{text}</p>
                                <ul className="mt-6 flex flex-wrap gap-2">
                                    {examples.map((name) => (
                                        <li key={name} className="rounded-full border border-border px-3 py-1 text-xs font-semibold">
                                            {name}
                                        </li>
                                    ))}
                                </ul>
                                <a href={href} className="mt-7 inline-flex items-center gap-1.5 self-start text-sm font-semibold">
                                    {cta}
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                            </article>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

/** What a plugin can do, and the ten systems it stands on so nobody rebuilds the foundation. */
function WhatAPluginDoes(): ReactElement {
    return (
        <section className="border-y border-border bg-muted/30 py-24" aria-labelledby="can-do-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">What can a plugin do?</p>
                    <h2 id="can-do-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">
                        Add the specialized functionality.
                    </h2>
                    <p className="mt-4 max-w-2xl text-lg leading-8 text-muted-foreground">
                        Hometown already provides accounts, messaging, scheduling, payments, reviews, service discovery,
                        and the marketplace.
                    </p>
                </Reveal>
                <div className="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {CAN_DO.map(({ icon: Icon, title, text }, i) => (
                        <Reveal key={title} delay={(i % 4) * 60}>
                            <div className="h-full rounded-2xl border border-border bg-card p-6">
                                <Icon className="h-6 w-6 text-foreground" aria-hidden="true" />
                                <p className="mt-4 text-lg font-semibold">{title}</p>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">{text}</p>
                            </div>
                        </Reveal>
                    ))}
                </div>
                <Reveal className="mt-20">
                    <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">Build on the platform</p>
                    <h3 className="mt-4 text-2xl font-semibold tracking-tight sm:text-4xl">Infrastructure is already here.</h3>
                    <p className="mt-3 max-w-2xl text-base text-muted-foreground">
                        Focus on what makes your plugin useful instead of rebuilding the foundation.
                    </p>
                </Reveal>
                <ol className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    {SYSTEMS.map((name, i) => (
                        <Reveal key={name} as="li" delay={(i % 5) * 50}>
                            <div className="rounded-2xl border border-border bg-card px-4 py-5">
                                <p className="text-xs font-semibold text-muted-foreground tabular-nums">{String(i + 1).padStart(2, '0')}</p>
                                <p className="mt-1 text-sm font-semibold">{name}</p>
                            </div>
                        </Reveal>
                    ))}
                </ol>
            </div>
        </section>
    );
}

/** The companies Hometown already works with, and the partnerships it would like to build next. */
function Partnerships(): ReactElement {
    return (
        <section id="partners" className="scroll-mt-20 py-24" aria-labelledby="partners-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal className="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                            Partnership concepts
                        </p>
                        <h2 id="partners-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">
                            Bring your platform to the pros.
                        </h2>
                    </div>
                    <a
                        href={PARTNERSHIP}
                        className="inline-flex min-h-11 items-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform hover:-translate-y-0.5"
                    >
                        <Building2 className="h-4 w-4" aria-hidden="true" />
                        Propose a partnership
                    </a>
                </Reveal>
                <div className="mt-12 grid grid-cols-1 gap-10 lg:grid-cols-2">
                    <div>
                        <h3 className="text-lg font-semibold">Works with</h3>
                        <ul className="mt-4 divide-y divide-border rounded-2xl border border-border bg-card">
                            {WORKS_WITH.map((item) => (
                                <li key={item.name} className="px-5 py-4">
                                    <p className="font-semibold">{item.name}</p>
                                    <p className="mt-0.5 text-sm text-muted-foreground">{item.text}</p>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <h3 className="text-lg font-semibold">Open concepts</h3>
                        <ul className="mt-4 grid gap-3">
                            {CONCEPTS.map((item) => (
                                <li key={item.name}>
                                    <a
                                        href={`/contact?subject=${encodeURIComponent(`Partnership concept: ${item.name}`)}`}
                                        className="group block rounded-2xl border border-dashed border-foreground/20 px-5 py-4 transition-colors hover:border-foreground/40 hover:bg-card"
                                    >
                                        <span className="flex items-center justify-between gap-3">
                                            <span className="font-semibold">{item.name}</span>
                                            <ArrowRight className="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-1" aria-hidden="true" />
                                        </span>
                                        <span className="mt-0.5 block text-sm text-muted-foreground">{item.text}</span>
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    );
}

/** The last word for a developer: start, or read first. */
function DevelopersCta({ open }: { open: boolean }): ReactElement {
    return (
        <section className="pb-24" aria-labelledby="developers-cta">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="relative overflow-hidden rounded-3xl bg-zinc-950 px-8 py-16 text-white sm:px-16 sm:py-20">
                        <div className="relative z-10 grid grid-cols-1 items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
                            <div>
                                <h2 id="developers-cta" className="text-3xl font-semibold tracking-tight sm:text-5xl">
                                    Build one great plugin.
                                </h2>
                                <p className="mt-4 max-w-lg text-base text-white/70">
                                    You keep 85% of every sale. We handle the store, billing, taxes and payouts.
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-3 lg:justify-end">
                                <a
                                    href={startBuilding(open)}
                                    className="inline-flex items-center gap-2 rounded-full bg-primary px-7 py-4 text-sm font-bold text-primary-foreground transition-transform hover:-translate-y-0.5"
                                >
                                    Start building
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                                <a
                                    href={DEVELOPER_DOCS}
                                    className="inline-flex items-center gap-2 rounded-full border border-white/25 px-7 py-4 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                                >
                                    Read the docs
                                    <ArrowUpRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}

/** /developers: the developer side of the store, from the owner's mockup, with the real program behind it. */
export default function DevelopersPage({ data }: { data: DevelopersData }): ReactElement {
    return (
        <div className="relative min-h-screen overflow-x-clip bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-foreground focus:px-4 focus:py-2 focus:text-background"
            >
                Skip to content
            </a>
            <GlassNavbar />
            <main id="main">
                <DeveloperHero open={data.open} requested="/requests" partners="#partners" as="h1" />
                <TwoPlatforms data={data} />
                <WhatAPluginDoes />
                <PanelDirectory />
                <WorkOrders />
                <HowPluginsShip />
                <OpenForDevelopers ideas={data.opportunities} total={data.requests_total} />
                <Partnerships />
                <DevelopersCta open={data.open} />
            </main>
            <FooterExtended />
        </div>
    );
}
