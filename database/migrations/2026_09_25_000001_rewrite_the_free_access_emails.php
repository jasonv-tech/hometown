<?php

declare(strict_types=1);

use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The three emails before the free access ends, rewritten (E2 B0, the wording approved by Abraham). More in
 * docs/internal/audit/2026_09_25_000001_rewrite_the_free_access_emails.md.
 */
return new class extends Migration
{
    /** Each email's subject, body and merge fields, before and after. */
    private const array EMAILS = [
        'offer_end_14d' => [
            [
                'Your free access ends {{end_date}}',
                <<<'MD'
                Hi {{first_name}},

                Everything in Hometown Workforce has been free for you since launch. That ends on {{end_date}}, two weeks from today.

                To keep the paid tools after that (the business number, the AI texting, photo estimates and the rest), open the app and choose a plan in **Settings → Subscription**. {{price_sentence}}

                Nothing is charged unless you choose a plan yourself. If you don't, your account, your customers and your jobs stay right where they are, with the free tools.
                MD,
                ['first_name', 'end_date', 'price_sentence'],
            ],
            [
                'Your free access ends {{end_date}}',
                <<<'MD'
                Hi {{first_name}},

                Hometown Workforce has been free since launch. That ends on {{end_date}}.

                From {{end_date}}, these tools need a plan:

                - **Pro**, {{pro_price}}: quotes from a photo, magic links for customer photos, unlimited jobs, photos and receipts, and sync across your devices.
                - **Workforce**, {{workforce_price}}: everything in Pro, plus the business number that answers and books your customers for you.

                Both start with a 7-day free trial. On {{end_date}}, open the app, go to **Settings** and tap **Upgrade to Pro** to choose one.

                If you don't choose a plan, you won't be charged. Your account, customers and jobs stay as they are, with the free tools.
                MD,
                ['first_name', 'end_date', 'pro_price', 'workforce_price'],
            ],
        ],
        'offer_end_3d' => [
            [
                '3 days left of free access',
                <<<'MD'
                Hi {{first_name}},

                Your free access ends on {{end_date}}, three days from now.

                If you want to keep the business number, the AI texting and the photo estimates, choose a plan in the app under **Settings → Subscription** before then. {{price_sentence}}

                No plan, no charge. Your account and your customers stay put either way.
                MD,
                ['first_name', 'end_date', 'price_sentence'],
            ],
            [
                'Reminder: your free access ends {{end_date}}',
                <<<'MD'
                Hi {{first_name}},

                Your free access ends on {{end_date}}.

                From that day, open the app, go to **Settings** and tap **Upgrade to Pro** to keep the tools that need a plan: **Pro** for {{pro_price}}, or **Workforce**, with the business number that answers your customers, for {{workforce_price}}. Both start with a 7-day free trial.

                If you don't choose a plan, you won't be charged. Your account, customers and jobs stay as they are.
                MD,
                ['first_name', 'end_date', 'pro_price', 'workforce_price'],
            ],
        ],
        'offer_end_0d' => [
            [
                'Your free access ended today',
                <<<'MD'
                Hi {{first_name}},

                The free period ended today. Your account, your customers and your jobs are all still here.

                To turn the paid tools back on (the business number, the AI texting, photo estimates and the rest), open the app and choose a plan in **Settings → Subscription**. {{price_sentence}}
                MD,
                ['first_name', 'end_date', 'price_sentence'],
            ],
            [
                'Your free access has ended',
                <<<'MD'
                Hi {{first_name}},

                Your free access ended on {{end_date}}. Your account, customers and jobs are all still here.

                To turn the paid tools back on, open the app, go to **Settings** and tap **Upgrade to Pro**. **Pro** is {{pro_price}}; **Workforce**, with the business number that answers your customers, is {{workforce_price}}. Both start with a 7-day free trial.
                MD,
                ['first_name', 'end_date', 'pro_price', 'workforce_price'],
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::EMAILS as $key => [$before, $after]) {
            $this->rewrite($key, $before, $after);
        }
    }

    public function down(): void
    {
        foreach (self::EMAILS as $key => [$before, $after]) {
            $this->rewrite($key, $after, $before);
        }
    }

    /**
     * @param  array{0: string, 1: string, 2: list<string>}  $from  subject, body, merge vars
     * @param  array{0: string, 1: string, 2: list<string>}  $to
     */
    private function rewrite(string $key, array $from, array $to): void
    {
        $row = DB::table('email_templates')->whereNull('company_id')->where('key', $key)->first();
        if ($row === null || $row->subject_line !== $from[0] || trim(Typed::string($row->body_markdown)) !== trim($from[1])) {
            return;
        }

        DB::table('email_templates')->where('id', $row->id)->update([
            'subject_line' => $to[0],
            'body_markdown' => $to[1],
            'merge_vars' => json_encode($to[2]),
            'updated_at' => now(),
        ]);
    }
};
