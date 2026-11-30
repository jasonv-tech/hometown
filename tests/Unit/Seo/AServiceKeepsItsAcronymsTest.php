<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Support\Seo\ServiceInASentence;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Service pages said "list prices for ac installation": the whole name was lowercased. */
final class AServiceKeepsItsAcronymsTest extends TestCase
{
    /** @return Iterator<string, array{string, string}> */
    public static function names(): Iterator
    {
        yield 'words' => ['Gutter Cleaning', 'gutter cleaning'];
        yield 'an acronym first' => ['AC Installation', 'AC installation'];
        yield 'a longer one' => ['HVAC Technician', 'HVAC technician'];
        yield 'two' => ['EV Charger Installation', 'EV charger installation'];
        yield 'with an ampersand' => ['IT & Networking', 'IT & networking'];
        yield 'already lower' => ['deck staining', 'deck staining'];
    }

    #[DataProvider('names')]
    public function test_a_service_mid_sentence_keeps_its_acronyms(string $name, string $inASentence): void
    {
        $this->assertSame($inASentence, ServiceInASentence::of($name));
    }
}
