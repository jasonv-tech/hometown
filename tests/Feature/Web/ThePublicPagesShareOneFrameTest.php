<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The public site had six headers: the help center had none and no styles (hsl() around colors that are not hsl), the
 * legal pages each drew their own, account deletion and copyright were always dark, and privacy's "Back to Home" went
 * to /about. Every server-rendered page now sits in the site's header and footer.
 */
final class ThePublicPagesShareOneFrameTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** @return array{services?: array{string, string}, privacy: array{string, string}, terms: array{string, string}, guidelines: array{string, string}, copyright: array{string, string}, support: array{string, string}, 'account deletion': array{string, string}, 'help center': array{string, string}} */
    public static function pages(): array
    {
        return [
            'privacy' => ['/privacy-policy', 'Privacy Policy'],
            'terms' => ['/terms-of-service', 'Terms of Service'],
            'guidelines' => ['/community-guidelines', 'Community Guidelines'],
            'copyright' => ['/legal/copyright', 'Copyright Notice'],
            'support' => ['/support', 'How can we help?'],
            'account deletion' => ['/account-deletion', 'Delete your account'],
            'help center' => ['/help', 'Find an answer'],
        ] + (getenv('FOSS_ONLY') === '1' ? [] : ['services' => ['/services', 'All home services']]);
    }

    #[DataProvider('pages')]
    public function test_the_page_sits_in_the_site_frame(string $path, string $heading): void
    {
        $this->get($path)
            ->assertOk()->assertSee($heading)->assertSeeHtml('id="site-header"')->assertSeeHtml('id="site-footer"')->assertDontSeeHtml('hsl(var(')
            ->assertDontSee('—');
    }

    public function test_the_help_center_lists_topics_and_opens_an_article(): void
    {
        $category = ArticleCategory::create(['slug' => 'quotes-invoices', 'title' => 'Quotes & invoices', 'sort_order' => 1]);
        $article = Article::create([
            'article_category_id' => $category->id, 'slug' => 'send-an-invoice', 'title' => 'Send an invoice',
            'excerpt' => 'From a finished job to money in your account.', 'body_md' => 'Open the job and choose Invoice.',
            'published_at' => now()->subDay(),
        ]);

        $this->get('/help')->assertOk()->assertSeeHtml('Quotes &amp; invoices')->assertSee('1 article');
        $this->get("/help/quotes-invoices/{$article->slug}")->assertOk()->assertSee('Send an invoice')->assertSee('Open the job and choose Invoice.');
    }

    public function test_a_missing_page_has_the_logo_and_a_way_back(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSeeHtml('/images/title-card.png')
            ->assertSee('Go to the home page')
            ->assertSee('Visit the help center');
    }

    /** A missing page inside an account sent people to the marketing home; a dead quote link said "Page not found". */
    public function test_a_missing_page_leads_back_to_where_the_person_was(): void
    {
        $this->get('/portal/contractor/no-such-page')->assertNotFound()->assertSeeHtml('href="/portal/contractor"')->assertSee('Back to your dashboard');
        $this->get('/dashboard/v2/no-such-page')->assertNotFound()->assertSee('Back to the panel');
        $this->get('/q/not-a-token')->assertNotFound()->assertSee('This quote link doesn’t work');
    }
}
