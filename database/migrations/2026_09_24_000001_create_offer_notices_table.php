<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The three emails to the pros before the launch giveaway ends (ADR-19, the E1 kit): one row per pro and stage, so a
 * stage goes out once however many times the daily command runs. The copy lives in `email_templates` as system
 * templates, editable without a deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 8);
            $table->date('offer_ends_on');
            $table->timestamp('sent_at');

            $table->unique(['user_id', 'stage', 'offer_ends_on']);
        });

        foreach ($this->templates() as $key => [$name, $subject, $body]) {
            $exists = DB::table('email_templates')->whereNull('company_id')->where('key', $key)->exists();
            if (! $exists) {
                DB::table('email_templates')->insert([
                    'company_id' => null,
                    'key' => $key,
                    'name' => $name,
                    'subject_line' => $subject,
                    'body_markdown' => $body,
                    'merge_vars' => json_encode(['first_name', 'end_date', 'price_sentence']),
                    'is_system' => true,
                    'locale' => 'en',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('email_templates')->whereNull('company_id')->whereIn('key', array_keys($this->templates()))->delete();
        Schema::dropIfExists('offer_notices');
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    private function templates(): array
    {
        return [
            'offer_end_14d' => [
                'Free access ends: two weeks before',
                'Your free access ends {{end_date}}',
                <<<'MD'
                Hi {{first_name}},

                Everything in Hometown Workforce has been free for you since launch. That ends on {{end_date}}, two weeks from today.

                To keep the paid tools after that (the business number, the AI texting, photo estimates and the rest), open the app and choose a plan in **Settings → Subscription**. {{price_sentence}}

                Nothing is charged unless you choose a plan yourself. If you don't, your account, your customers and your jobs stay right where they are, with the free tools.
                MD,
            ],
            'offer_end_3d' => [
                'Free access ends: three days before',
                '3 days left of free access',
                <<<'MD'
                Hi {{first_name}},

                Your free access ends on {{end_date}}, three days from now.

                If you want to keep the business number, the AI texting and the photo estimates, choose a plan in the app under **Settings → Subscription** before then. {{price_sentence}}

                No plan, no charge. Your account and your customers stay put either way.
                MD,
            ],
            'offer_end_0d' => [
                'Free access ends: the day it ends',
                'Your free access ended today',
                <<<'MD'
                Hi {{first_name}},

                The free period ended today. Your account, your customers and your jobs are all still here.

                To turn the paid tools back on (the business number, the AI texting, photo estimates and the rest), open the app and choose a plan in **Settings → Subscription**. {{price_sentence}}
                MD,
            ],
        ];
    }
};
