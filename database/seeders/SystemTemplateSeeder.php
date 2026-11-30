<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemTemplateSeeder extends Seeder
{
    private const array EMAIL_TEMPLATES = [
        [
            'key' => 'welcome',
            'name' => 'Welcome Email',
            'subject_line' => 'Welcome to {{company_name}}!',
            'body_markdown' => "Hi {{first_name}},\n\nThank you for choosing **{{company_name}}**! We're excited to work with you.\n\nIf you have any questions, don't hesitate to reach out.\n\nBest,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name'],
        ],
        [
            'key' => 'quote_sent',
            'name' => 'Quote Sent',
            'subject_line' => 'Your quote from {{company_name}} — #{{quote_number}}',
            'body_markdown' => "Hi {{first_name}},\n\nHere's your quote for **{{service_type}}**.\n\n**Total: \${{total}}**\n\n[View & Approve Your Quote]({{quote_url}})\n\nThis quote is valid until {{valid_until}}.\n\nBest,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'quote_number', 'service_type', 'total', 'quote_url', 'valid_until'],
        ],
        [
            'key' => 'quote_approved',
            'name' => 'Quote Approved Confirmation',
            'subject_line' => 'Quote #{{quote_number}} approved — {{company_name}}',
            'body_markdown' => "Hi {{first_name}},\n\nGreat news — your quote **#{{quote_number}}** has been approved!\n\nWe'll be in touch shortly to schedule your **{{service_type}}** appointment.\n\nThank you,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'quote_number', 'service_type'],
        ],
        [
            'key' => 'appointment_scheduled',
            'name' => 'Appointment Scheduled',
            'subject_line' => 'Your appointment is confirmed — {{date}}',
            'body_markdown' => "Hi {{first_name}},\n\nYour **{{service_type}}** appointment is confirmed:\n\n- **Date:** {{date}}\n- **Time:** {{time}}\n- **Address:** {{address}}\n\nNeed to reschedule? Reply to this email or call us.\n\nSee you soon,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'service_type', 'date', 'time', 'address'],
        ],
        [
            'key' => 'reminder_24h',
            'name' => 'Appointment Reminder (24h)',
            'subject_line' => 'Reminder: your appointment tomorrow at {{time}}',
            'body_markdown' => "Hi {{first_name}},\n\nJust a friendly reminder — your **{{service_type}}** appointment is tomorrow:\n\n- **Time:** {{time}}\n- **Address:** {{address}}\n\nPlease make sure someone is available to let our technician in.\n\nThanks,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'service_type', 'time', 'address'],
        ],
        [
            'key' => 'review_request',
            'name' => 'Review Request',
            'subject_line' => 'How did we do? — {{company_name}}',
            'body_markdown' => "Hi {{first_name}},\n\nThank you for choosing **{{company_name}}** for your recent **{{service_type}}** job!\n\nWe'd love to hear how it went. Your feedback helps us improve and helps other customers find quality service.\n\n[Leave a Review]({{review_url}})\n\nThank you,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'service_type', 'review_url'],
        ],
        [
            'key' => 'payment_receipt',
            'name' => 'Payment Receipt',
            'subject_line' => 'Payment received — ${{amount}} — {{company_name}}',
            'body_markdown' => "Hi {{first_name}},\n\nWe've received your payment of **\${{amount}}** for **{{service_type}}**.\n\n- **Payment method:** {{method}}\n- **Date:** {{date}}\n- **Reference:** {{reference}}\n\nThank you for your business!\n\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'amount', 'service_type', 'method', 'date', 'reference'],
        ],
        [
            'key' => 'invoice_overdue',
            'name' => 'Invoice Overdue',
            'subject_line' => 'Invoice overdue — {{company_name}}',
            'body_markdown' => "Hi {{first_name}},\n\nThis is a friendly reminder that your invoice of **\${{amount}}** for **{{service_type}}** is now overdue.\n\n[Pay Now]({{pay_url}})\n\nIf you've already sent payment, please disregard this message.\n\nThank you,\n{{company_name}}",
            'merge_vars' => ['first_name', 'company_name', 'amount', 'service_type', 'pay_url'],
        ],
    ];

    private const array SMS_TEMPLATES = [
        [
            'key' => 'appointment_scheduled',
            'name' => 'Appointment Scheduled',
            'body' => 'Hi {{first_name}}, your {{service_type}} appointment with {{company_name}} is confirmed for {{date}} at {{time}}. Reply STOP to opt out.',
        ],
        [
            'key' => 'reminder_24h',
            'name' => 'Appointment Reminder (24h)',
            'body' => 'Reminder: your {{service_type}} appointment with {{company_name}} is tomorrow at {{time}}. Please have someone available. Reply STOP to opt out.',
        ],
        [
            'key' => 'review_request',
            'name' => 'Review Request',
            'body' => "Hi {{first_name}}, thanks for choosing {{company_name}}! We'd love your feedback: {{review_url}} Reply STOP to opt out.",
        ],
        [
            'key' => 'quote_sent',
            'name' => 'Quote Sent',
            'body' => 'Hi {{first_name}}, {{company_name}} sent you a quote for {{service_type}}: {{quote_url}} Reply STOP to opt out.',
        ],
        [
            'key' => 'payment_receipt',
            'name' => 'Payment Receipt',
            'body' => 'Hi {{first_name}}, {{company_name}} received your payment of ${{amount}}. Thank you! Reply STOP to opt out.',
        ],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::EMAIL_TEMPLATES as $tpl) {
            DB::table('email_templates')->updateOrInsert(
                ['company_id' => null, 'key' => $tpl['key'], 'locale' => 'en'],
                array_merge($tpl, [
                    'merge_vars' => json_encode($tpl['merge_vars'], JSON_THROW_ON_ERROR),
                    'company_id' => null,
                    'is_system' => true,
                    'locale' => 'en',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
            );
        }

        foreach (self::SMS_TEMPLATES as $tpl) {
            DB::table('sms_templates')->updateOrInsert(
                ['company_id' => null, 'key' => $tpl['key'], 'locale' => 'en'],
                array_merge($tpl, [
                    'company_id' => null,
                    'merge_vars' => json_encode(['first_name', 'company_name', 'service_type', 'date', 'time', 'review_url', 'quote_url', 'amount']),
                    'is_system' => true,
                    'locale' => 'en',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]),
            );
        }
    }
}
