<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\Help\HelpMarkdown;
use Illuminate\Database\Seeder;

/**
 * Help center initial content. The article body is markdown, cached as simple HTML in body_html so the public page
 * needs no markdown parser. More in docs/internal/audit/HelpCenterSeeder.md.
 */
final class HelpCenterSeeder extends Seeder
{
    private const array ARTICLES = [
        // Getting started
        ['cat' => 'getting-started', 'slug' => 'how-the-platform-works', 'title' => 'How Hometown Workforce works',
            'excerpt' => 'A 2-minute tour of the three portals: client, contractor, and admin.',
            'body' => "## Three portals, one platform\n\nHometown Workforce is split into three places, each tuned for a role:\n\n- **Clients** book services through a friendly AI scheduler at /portal/chat?new=1.\n- **Contractors** run their own CRM (jobs, quotes, invoices, network, referrals) at /portal/contractor.\n- **Admins** review verifications, monitor the AI matcher, and manage the platform at /dashboard/v2.\n\nYour account starts on whichever side you signed up as. Dual-profile accounts can switch from the avatar menu in the top-right.\n\n## What's unique\n\n- **AI-driven intake.** Clients describe what they need in plain language; the AI matches them with a verified contractor and proposes time slots.\n- **Contractor-to-contractor referrals.** If you can't take a job, you can pass it to a friend in your network with one click.\n- **Real verification.** Public client jobs only route to contractors who passed identity verification — your CRM is unlocked the moment you sign up."],
        ['cat' => 'getting-started', 'slug' => 'sign-up-as-a-contractor', 'title' => 'Sign up as a contractor',
            'excerpt' => 'What happens during contractor signup, and how soon you can start working.',
            'body' => "## Sign up\n\n1. Visit /register and pick the contractor option.\n2. Fill in name, email, phone, password.\n3. After signup you land on a guided onboarding for your business profile.\n\n## What you can do immediately\n\nThe minute you finish onboarding:\n\n- Schedule your own jobs (Quick Schedule).\n- Send quotes and invoices.\n- Connect with other contractors.\n- Pass and receive job referrals.\n\n## What unlocks after verification\n\n**Public client jobs from the AI scheduler.** When a stranger walks in via /portal/chat and says \"I need an electrician,\" we only route them to contractors who passed identity verification. Upload your ID + (optional) license / insurance from /portal/contractor/verification — admin review is usually 1–2 business days."],
        ['cat' => 'getting-started', 'slug' => 'sign-up-as-a-client', 'title' => 'Sign up as a client',
            'excerpt' => 'A 30-second signup gets you a portal where the AI books services for you.',
            'body' => "## Sign up\n\nVisit /register and create your account. We only ask for the basics — name, email, phone, password. You can add your address later from /portal/account.\n\n## Book your first service\n\n1. Click \"New service\" or visit /portal/chat?new=1.\n2. Describe what you need in plain language.\n3. The AI proposes a contractor + time. Confirm and you're booked.\n\nWe never share your phone or address with the contractor until the job is confirmed."],

        // Scheduling
        ['cat' => 'scheduling', 'slug' => 'create-a-job-quick-schedule', 'title' => 'Create a job manually (Quick Schedule)',
            'excerpt' => 'For jobs you booked on your own — phone, walk-up, repeat client.',
            'body' => "## When to use it\n\nUse Quick Schedule (/portal/contractor/quick-schedule) when a client booked you outside the platform — you got a call, a text, a referral, whatever. The AI scheduler is for new clients who came through Hometown Workforce.\n\n## Walk-through\n\n1. Pick or create the customer.\n2. Pick the listing (service category) and price.\n3. Pick the date + time.\n4. Save. Calendar updates instantly; the customer sees the appointment in their portal."],
        ['cat' => 'scheduling', 'slug' => 'inline-ai-forms', 'title' => 'How the AI asks for missing info',
            'excerpt' => 'Inline forms (info_request) and soft nudges (info_nudge) — never plain prose.',
            'body' => "## We never ask for private data in chat\n\nWhen the AI needs a phone number, a street address, or any other typed data, it shows you a small structured form right inside the chat. You're always in control — you can fill it, skip it, or open your profile page instead.\n\nFor anything that's nice-to-have rather than required, the AI shows a **soft nudge** (\"Want to add this to your profile?\") that links you to /portal/account with the right field focused."],

        // Quotes & invoices
        ['cat' => 'quotes-invoices', 'slug' => 'send-a-quote', 'title' => 'Send a quote to a client',
            'excerpt' => 'Build a quote with line items, taxes, deposits, and send it for approval.',
            'body' => "## From the dashboard\n\nClick **+ New quote** in the contractor dashboard. The form pops up immediately.\n\n## Fill it in\n\n1. Client (existing or new).\n2. Service category and listing.\n3. Line items — add as many as you need.\n4. Tax + deposit, if applicable.\n5. Click **Save & send**.\n\nThe client gets an email with a public link to approve or decline. You see the status update in real time on /portal/contractor/quotes."],
        ['cat' => 'quotes-invoices', 'slug' => 'convert-quote-to-invoice', 'title' => 'Convert a quote to an invoice',
            'excerpt' => 'Once the client approves, one click turns the quote into a payable invoice.',
            'body' => "## When the client approves\n\n1. Open the quote at /portal/contractor/quotes/{id}.\n2. Click **Convert to invoice**.\n3. The invoice inherits everything from the quote. You can adjust before sending.\n4. Send by email (the client gets a pay link) or print/PDF.\n\n## Payments\n\nIf you've connected Stripe (rolling out soon), the client can pay the invoice with a card from the public link. Otherwise, mark it paid manually once you receive cash/check/transfer."],

        // Verification
        ['cat' => 'verification', 'slug' => 'how-verification-works', 'title' => 'How identity verification works',
            'excerpt' => 'Why we verify, what you upload, how long it takes.',
            'body' => "## Why\n\nClients trust Hometown Workforce because every contractor in the public matcher passed an admin-reviewed identity check. Without verification you can still use the CRM for your own jobs, but new clients won't be routed to you.\n\n## What to upload\n\nFrom /portal/contractor/verification, upload:\n\n- **Government ID** (driver's license, state ID, or passport — front + back).\n- **Business license** (optional but speeds up review for licensed trades).\n- **Liability insurance** (optional; helps for jobs that require proof).\n- **W-9** (optional now; required before Stripe payouts).\n\n## Timing\n\nAdmins usually review within 1–2 business days. You'll get an email when the decision is made; if rejected, the email and the page tell you what to fix."],
        ['cat' => 'verification', 'slug' => 'profile-edit-re-approval', 'title' => 'Why some profile edits need re-approval',
            'excerpt' => 'Critical fields like business name and hourly rate go through admin review.',
            'body' => "## What requires re-approval\n\nOnce you're verified, changes to a few critical fields go to a re-approval queue instead of applying immediately:\n\n- Business name\n- Primary specialty\n- Hourly rate\n- Service area / ZIP\n- Your legal first/last name\n- Listing titles\n\n## What applies instantly\n\nEverything else — avatar, listing descriptions, social links, calendar, etc.\n\n## Why\n\nNew clients booking you through the AI see your profile as it stood when we verified you. We don't want a verified electrician to silently rebrand as a roofer."],

        // Network & referrals
        ['cat' => 'network-referrals', 'slug' => 'invite-a-contractor', 'title' => 'Invite a contractor to your network',
            'excerpt' => 'Build a trusted network so you can pass jobs back and forth.',
            'body' => "## Invite\n\n1. Go to /portal/contractor/network.\n2. Search by name or email and send an invite.\n3. Or invite an outsider by email — they get a link to sign up; once they do, you're connected automatically.\n\n## Why bother\n\nYour network is who you can hand jobs to. The platform tracks every referral and what came back so the relationship pays off."],
        ['cat' => 'network-referrals', 'slug' => 'pass-a-job', 'title' => 'Pass a job to a friend',
            'excerpt' => 'Send a job you can\'t take to a connection — they get notified, you stay in the loop.',
            'body' => "## How\n\n1. Open the job at /portal/contractor/projects/{id}.\n2. Click **Pass this job**.\n3. Pick a connection or post it open to your network.\n4. They get an email + in-app notification with a link to claim it.\n\n## What happens after\n\nIf they claim, the job moves to their portal but the original record stays linked to you. Their commission to you (if any) is tracked."],

        // Payments
        ['cat' => 'payments', 'slug' => 'how-payments-work', 'title' => 'How payments work on Hometown Workforce',
            'excerpt' => 'Money flows directly client → contractor via Stripe Connect. We never touch your funds.',
            'body' => "## Stripe Connect\n\nWe use Stripe Connect: each contractor connects their own Stripe account, and clients pay you directly. Hometown Workforce never holds your money.\n\n## What this means for liability\n\nThe platform isn't a payment processor — Stripe is. Disputes, chargebacks, payouts: all handled by Stripe under your account.\n\n## When does this go live?\n\nThe Stripe Connect onboarding is rolling out in the next release. Until then, you can mark invoices paid manually and handle payment outside the platform."],

        // Account & billing
        ['cat' => 'account-billing', 'slug' => 'complete-your-profile', 'title' => 'Complete your profile',
            'excerpt' => 'A complete profile means faster booking, fewer back-and-forth questions, better matches.',
            'body' => "## What \"complete\" means\n\nWe show a stepper on your dashboard listing exactly what's missing. Each item links straight to the field. The list is data-driven — there's no checklist hard-coded anywhere.\n\n## Why bother\n\nThe AI scheduler reads what's on your profile and uses it instead of asking the user mid-chat. A complete profile = fewer questions for your clients = more conversions."],
        ['cat' => 'account-billing', 'slug' => 'switch-profiles', 'title' => 'Switch between client and contractor',
            'excerpt' => 'Dual-profile users can flip between client and contractor mode anytime.',
            'body' => "## How\n\nClick your avatar in the top-right of any portal page → **Switch to client / contractor**. Your session stays logged in; only the active view changes.\n\n## Use cases\n\n- Contractor mode: manage jobs, refer, network.\n- Client mode: book services for yourself or a friend you're managing for."],

        // AI assistant
        ['cat' => 'ai-assistant', 'slug' => 'how-the-ai-decides', 'title' => 'How the AI decides what to ask',
            'excerpt' => 'Zero hardcoded rules. The AI sees what your profile has and adapts.',
            'body' => "## No hardcoded rules\n\nThe AI is told what's on your profile (filled fields + missing ones), the service you're asking about, and the available payload schemas — and decides ALONE whether to ask, what to ask, and how (inline form vs deep-link).\n\n## What this means for you\n\nThe AI won't ask for the same data twice. If you already have your phone on file, it doesn't pester. If something specific to your job matters (gate code, brand/model, stories of the house), it asks once with a structured form so the contractor has what they need."],
        ['cat' => 'ai-assistant', 'slug' => 'ai-help-search', 'title' => 'Ask the AI about how to do anything',
            'excerpt' => 'Type "how do I send an invoice?" — get a cited answer in seconds.',
            'body' => "## Where to ask\n\n- /help has a free-text \"Ask in plain English\" widget that pulls from this entire help center.\n- Inside the admin command palette (⌘K) help articles appear alongside users + appointments.\n- The contractor home AI assistant uses the same engine for any non-scheduling question.\n\n## How it works\n\nWe search the help center, hand the top candidates to the model, and require it to cite article slugs in its answer. You see the answer + the articles it cited. If it can't find a confident answer, it tells you so — it never invents references."],
    ];

    private const array CATEGORIES = [
        ['slug' => 'getting-started', 'title' => 'Getting started', 'icon' => 'rocket', 'sort' => 10],
        ['slug' => 'scheduling', 'title' => 'Scheduling jobs', 'icon' => 'calendar', 'sort' => 20],
        ['slug' => 'quotes-invoices', 'title' => 'Quotes & invoices', 'icon' => 'file-text', 'sort' => 30],
        ['slug' => 'verification', 'title' => 'Verification', 'icon' => 'shield-check', 'sort' => 40],
        ['slug' => 'network-referrals', 'title' => 'Network & referrals', 'icon' => 'users', 'sort' => 50],
        ['slug' => 'payments', 'title' => 'Payments', 'icon' => 'credit-card', 'sort' => 60],
        ['slug' => 'account-billing', 'title' => 'Account & billing', 'icon' => 'settings', 'sort' => 70],
        ['slug' => 'ai-assistant', 'title' => 'AI assistant', 'icon' => 'sparkles', 'sort' => 80],
    ];

    public function run(): void
    {

        $catModels = [];
        foreach (self::CATEGORIES as $c) {
            $catModels[$c['slug']] = ArticleCategory::firstOrCreate(
                ['slug' => $c['slug']],
                ['title' => $c['title'], 'icon' => $c['icon'], 'sort_order' => $c['sort']],
            );
        }

        foreach (self::ARTICLES as $a) {
            $cat = $catModels[$a['cat']];
            Article::firstOrCreate(
                ['article_category_id' => $cat->id, 'slug' => $a['slug'], 'language' => 'en'],
                [
                    'title' => $a['title'],
                    'excerpt' => $a['excerpt'],
                    'body_md' => $a['body'],
                    'body_html' => HelpMarkdown::toHtml($a['body']),
                    'language' => 'en',
                    'published_at' => now(),
                ],
            );
        }
    }
}
