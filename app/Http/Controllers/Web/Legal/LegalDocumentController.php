<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Legal;

use App\Http\Controllers\Controller;
use App\Support\LegalDocument;
use Illuminate\View\View;

/**
 * The Estimate API's legal texts, published from the Markdown in docs/legal: the file is the source and
 * the page only renders it, so the version a tenant accepted is the text in the repository at that date.
 */
final class LegalDocumentController extends Controller
{
    /** slug => [file, language, the same text in the other language] */
    private const array DOCUMENTS = [
        'api-terms' => ['api-terms.md', 'en', 'api-terms/es'],
        'api-terms/es' => ['api-terms.es.md', 'es', 'api-terms'],
        'dpa' => ['dpa.md', 'en', 'dpa/es'],
        'dpa/es' => ['dpa.es.md', 'es', 'dpa'],
        'subprocessors' => ['subprocessors.md', 'en', null],
        'privacidad-mx' => ['privacy-mx.md', 'es-MX', null],
    ];

    public function __invoke(string $document, ?string $language = null): View
    {
        $slug = $language === null ? $document : $document.'/'.$language;
        [$file, $lang, $other] = self::DOCUMENTS[$slug] ?? abort(404);

        return view('legal.document', [
            'document' => LegalDocument::read($file),
            'lang' => $lang,
            'spanish' => str_starts_with($lang, 'es'),
            'otherLanguage' => $other === null ? null : '/legal/'.$other,
        ]);
    }
}
