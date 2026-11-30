<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\Offer;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * One of the three emails before the launch giveaway ends, written from its
 * system template in `email_templates` (`offer_end_14d`, `offer_end_3d`,
 * `offer_end_0d`). See `offer:send-end-notices`.
 */
final class OfferEndingMail extends QueuedMail
{
    public const array PREHEADERS = [
        'offer_end_14d' => 'What changes when your free access ends, and what each plan costs.',
        // Not a second copy of the subject: the inbox shows both side by side.
        'offer_end_3d' => 'Pro or Workforce, each with a 7-day free trial.',
        'offer_end_0d' => 'Your account and your customers are still here.',
    ];

    /**
     * @param  string|null  $sampleFor  set on a sample sent before its day: the
     *                                  subject says when the real one goes out,
     *                                  so nobody takes the sample for the real one
     */
    public function __construct(public User $user, public EmailTemplate $template, public ?string $sampleFor = null) {}

    /** @return array<string, string> */
    public function vars(): array
    {
        return [
            'first_name' => trim((string) $this->user->first_name) !== '' ? trim((string) $this->user->first_name) : 'there',
            // No date only happens in a preview: nothing is sent without one.
            'end_date' => Offer::freeUntilLabel() !== '' ? Offer::freeUntilLabel() : 'December 1',
            'pro_price' => Offer::proPrice(),
            'workforce_price' => Offer::priceAfter(),
            // For a template an admin wrote before the two prices had their own.
            'price_sentence' => Offer::priceSentence(),
        ];
    }

    public function envelope(): Envelope
    {
        $subject = (string) $this->template->subject_line;
        foreach ($this->vars() as $key => $value) {
            $subject = str_replace('{{'.$key.'}}', $value, $subject);
        }

        if ($this->sampleFor !== null) {
            $subject = "[Sample, goes out {$this->sampleFor}] {$subject}";
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.offer.ending',
            with: [
                'body' => new HtmlString(Str::markdown($this->template->render($this->vars()), [
                    'html_input' => 'escape',
                    'allow_unsafe_links' => false,
                ])),
                'preheader' => self::PREHEADERS[$this->template->key] ?? '',
                'planUrl' => url('/faq/plan'),
            ],
        );
    }
}
