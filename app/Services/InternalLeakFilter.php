<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Last line of defense on the assistant's own words. Applies ONLY to text the assistant wrote, never to a customer's
 * message, who may say "system" or "confirmation" naturally. More in docs/internal/audit/InternalLeakFilter.md.
 */
class InternalLeakFilter
{
    /**
     * Every pattern must be something the assistant would NEVER say to a customer. Anything a plumber, a landscaper or
     * an HVAC tech could plausibly text ("your septic system", "prompt service", "the back end of the unit", "your
     * booking confirmation is on its way") must NOT be here. More in docs/internal/audit/InternalLeakFilter.md.
     */
    private const array PATTERNS = [
        // Internal JSON contract + tool_context keys, parroted verbatim.
        '/\b(tool_context|proposed_times|selected_option|selected_package_id|selected_listing_id|next_question|chosen_time|booking_ready|scheduling_complete|possible_tags|normalized_address|confirmation_quote|requires_server_action|estimated_price_min|estimated_price_max|estimated_price_range|early_availability|service_hint|is_ai_active|sms_contractor_user_id|appointment_id|listing_id|company_id|user_zip)\b/i',

        // An action label written with an equals sign or a colon, quoted or bare
        '/\baction\s*["\']?\s*[:=]\s*["\']?\s*(schedule|ask|open_request|availability_check|early_availability_check|find_cheaper_option|info_request|info_nudge|cancel|modify_existing|schedule_new|query_history|general)\b/i',

        // The platform's own action / intent labels written bare. All snake_case: a
        // customer-facing sentence never contains them.
        '/\b(modify_existing|schedule_new|query_history|availability_check|availability_check_specific|availability_check_range|open_request|find_cheaper_option|early_availability_check|info_request|info_nudge)\b/i',

        // "SYSTEM:" / "SYSTEM EVENT: Schedule blocked". Case-sensitive on
        // purpose: shouted SYSTEM is the platform's marker, "septic system" is a customer's.
        '/\bSYSTEM(\s+EVENT)?\s*[:\-]/',
        '/\bsystem\s+(event|message|prompt|instruction)\b/i',
        '/\bSISTEMA(\s+EVENTO)?\s*[:\-]/',
        '/\bmensaje\s+de\s+sistema\b/iu',

        // Narrating the customer in the third person, to their face.
        '/\bthe\s+customer\b(?!\s+(service|portal|care|support|reviews?))/i',
        '/\bcustomer\s+(chose|chooses|has\s+chosen|selected|picked|opted|confirmed|declined)\b/i',
        '/\bel\s+cliente\s+(eligi|escogi|seleccion|confirm|pidi|prefiri)/iu',

        // Booking-gate bureaucracy. NOT "your booking confirmation is on its way", that one is legitimate and must
        // survive.
        '/\bexplicit\s+(booking\s+|user\s+|customer\s+)?confirmation\b/i',
        '/\bconfirmation\s+(is|was|remains)\s+still\s+(required|needed|pending|outstanding)\b/i',
        '/\b(booking|user|customer)\s+confirmation\s+(is|was|remains)\s+(required|needed|pending|outstanding)\b/i',
        '/\b(awaiting|pending)\s+(explicit\s+)?(booking\s+|user\s+|customer\s+)?confirmation\b/i',
        '/\bschedule\s+blocked\b/i',
        '/\bbooking\s+(was\s+)?blocked\b/i',
        '/confirmaci[oó]n\s+expl[ií]cita/iu',
        '/se\s+requiere\s+(una\s+)?confirmaci[oó]n/iu',
        '/\b(falta|pendiente\s+de)\s+confirmaci[oó]n/iu',

        // The platform's plumbing, named out loud. "the backend" but never "the backend of
        // the unit", which is a real thing a tech says about a machine.
        '/\b(the|our|my|a)\s+back-?end\b(?!\s+of\b)/i',
        '/\b(the\s+)?(backend|server|api|database|queue|webhook|endpoint)\s+(blocked|rejected|returned|threw|errored)\b/i',
        '/\b(tool|function)\s+call\b/i',
        '/\bJSON\b/',
        '/\b(LLM|GPT|OpenAI|DeepSeek)\b/i',
        '/\bsystem\s+prompt\b/i',
        '/\bmi\s+(sistema|servidor)\s+(bloque|rechaz|devolvi)/iu',
    ];

    /** True when the assistant's text carries internal state. */
    public function leaks(string $text): bool
    {
        return $this->firstMatch($text) !== null;
    }

    /** The pattern that tripped, for the log. Null when the text is clean. */
    public function firstMatch(string $text): ?string
    {
        if (trim($text) === '') {
            return null;
        }

        foreach (self::PATTERNS as $p) {
            if (preg_match($p, $text) === 1) {
                return $p;
            }
        }

        return null;
    }

    /**
     * Drop the leaking sentences, keep the assistant's own clean ones. Returns '' when nothing survives (or when the
     * remainder still leaks), so the caller can decide, never a mangled half-sentence.
     */
    public function redact(string $text): string
    {
        $parts = str(trim($text))->split('/(?<=[.!?\n])\s+/u', -1, PREG_SPLIT_NO_EMPTY)->all();
        $kept = [];
        foreach ($parts as $part) {
            if (! $this->leaks($part)) {
                $kept[] = trim($part);
            }
        }

        $out = trim(implode(' ', $kept));

        return $this->leaks($out) ? '' : $out;
    }

    /**
     * The one sentence here the AI did not write. It exists because the only other option, once nothing the model wrote
     * survives, is to send nothing, and silence on an SMS thread is the worse bug. It is a question, so the customer
     * answers and the next turn is the model's again.
     */
    public function neutralReply(string $lang = 'en'): string
    {
        return str_starts_with($lang, 'es')
            ? '¿Qué día y hora te funcionan mejor?'
            : 'What day and time work best for you?';
    }
}
