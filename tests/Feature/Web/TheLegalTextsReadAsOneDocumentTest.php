<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Tests\TestCase;

/** A legal page carries the document's own title, says its version once, lists its sections and links to its translation. */
final class TheLegalTextsReadAsOneDocumentTest extends TestCase
{
    public function test_the_terms_page_names_itself_as_the_document_does_and_dates_itself_once(): void
    {
        $page = $this->get('/legal/api-terms')->assertOk();

        $page
            ->assertSeeHtml('<title>Estimate API Terms of Service · Hometown Workforce</title>')
            ->assertSeeHtml('<meta name="description" content="Estimate API Terms of Service of Hometown Workforce, LLC.">')
            ->assertSee('Version 2026-10-18, in effect since that date.')
            ->assertDontSee('Effective: 2026-10-18')
            ->assertSeeHtml('<a href="/legal/api-terms/es" lang="es" hreflang="es">Leer en español</a>')
            ->assertSeeHtml('<a href="#1-about-these-terms">1. About these Terms</a>')
            ->assertSeeHtml('<h2 id="1-about-these-terms">1. About these Terms</h2>');
    }

    public function test_the_spanish_page_speaks_spanish_around_the_text(): void
    {
        $this->get('/legal/dpa/es')
            ->assertOk()
            ->assertSeeHtml('<title>Acuerdo de Tratamiento de Datos · Hometown Workforce</title>')
            ->assertSeeHtml('content="Acuerdo de Tratamiento de Datos de Hometown Workforce, LLC."')
            ->assertSee('Versión 2026-10-18, vigente desde esa fecha.')
            ->assertSeeHtml('<nav class="site-doc-contents" aria-label="Contenido">')
            ->assertSeeHtml('<a href="/legal/dpa" lang="en" hreflang="en">Read in English</a>');
    }

    public function test_a_text_with_no_translation_links_to_none_and_its_tables_span_the_column(): void
    {
        $this->get('/legal/subprocessors')
            ->assertOk()
            ->assertDontSee('Leer en español')
            ->assertSeeHtml('<div class="site-doc-table"><table>');
        $this->get('/legal/privacidad-mx')->assertOk()->assertDontSee('Read in English');
        $this->get('/legal/privacy')->assertNotFound();
    }
}
