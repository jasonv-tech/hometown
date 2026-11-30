<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ChatText;
use PHPUnit\Framework\TestCase;

/**
 * Chat replies are markdown for the chat; in a list or a notification the
 * asterisks and brackets showed as written and a cut fell mid-word.
 */
final class ChatTextTest extends TestCase
{
    public function test_a_reply_reads_as_plain_text(): void
    {
        $this->assertSame(
            'Hometown Workforce will send a pro. Starting price: $150-$200.',
            ChatText::preview('**[Hometown Workforce]** will send a pro. **Starting price:** $150-$200.'),
        );
        $this->assertSame('Book it here, or ask a question.', ChatText::preview("[Book it here](https://wfskills.com/b/1),\n\n- or ask a question."));
    }

    public function test_a_cut_falls_between_words(): void
    {
        $preview = ChatText::preview('Your gutters can be cleaned on Friday morning by Whitfield Fence and Deck', 40);

        $this->assertSame('Your gutters can be cleaned on Friday…', $preview);
    }

    /** Cut at 42 characters, a list of conversations reads the same opening eleven times. */
    public function test_a_conversation_is_named_by_what_was_first_asked(): void
    {
        $this->assertSame('Need my gutters cleaned, one story house in Gulfport 39501', ChatText::title('Need my gutters cleaned, one story house in Gulfport 39501'));
        $this->assertSame(
            'Need my gutters cleaned on a one story house in Gulfport 39501, and the downspouts checked…',
            ChatText::title('Need my gutters cleaned on a one story house in Gulfport 39501, and the downspouts checked for leaks too'),
        );
        $this->assertSame('New conversation', ChatText::title(null));
        $this->assertSame('New conversation', ChatText::title('**  **'));
    }

    /** It stripped every # and _ it met: "Unit #4" read "Unit 4" and "Jo_Ann" read "JoAnn". */
    public function test_numbers_and_names_keep_their_marks(): void
    {
        $this->assertSame('Hometown Workforce will send a pro to Unit #4. Ask for Jo_Ann.', ChatText::preview('**[Hometown Workforce]** will send a pro to Unit #4. Ask for Jo_Ann.', 200));
    }

    /**
     * 11,284 of Homie's replies called every pro "background-checked, insured",
     * which the team does not check. The notifications list showed it to the
     * customer again as if said today.
     */
    public function test_a_preview_says_what_the_team_checks(): void
    {
        $this->assertSame(
            'Hometown Workforce has 2 verified professionals available for your siding job.',
            ChatText::preview('**[Hometown Workforce]** has 2 background-checked, insured professionals available for your **siding** job.', 200),
        );
        $this->assertSame('We’ll send a verified professional to fix the faucet.', ChatText::preview('We’ll send a background-checked, insured professional to fix the faucet.', 200));
        // "Verified by the team from <company>" must not read as the company's own team.
        $this->assertSame(
            'Hometown Workforce will send a verified professional from Whitfield Fence & Deck to handle your gutter cleaning.',
            ChatText::preview('Hometown Workforce will send a background-checked, insured professional from Whitfield Fence & Deck to handle your gutter cleaning.', 200),
        );
    }
}
