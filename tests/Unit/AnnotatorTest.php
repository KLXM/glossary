<?php

namespace Klxm\Glossary\Tests\Unit;

use Klxm\Glossary\Annotator;
use Klxm\Glossary\Glossary;
use PHPUnit\Framework\TestCase;

/** Marking in the text and the helpers for spellings and short texts – without database */
final class AnnotatorTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $terms = [
        ['id' => 1, 'key' => 'spf', 'term' => 'SPF', 'short' => 'Absender-Prüfung.', 'variants' => [], 'url' => '/glossar/spf'],
        ['id' => 2, 'key' => 'barrierefreiheit', 'term' => 'Barrierefreiheit', 'short' => 'Zugang für alle.', 'variants' => ['barrierefrei'], 'url' => null],
    ];

    public function testMarksFirstOccurrenceOutsideHeadingsLinksAndButtons(): void
    {
        $a = new Annotator($this->terms, ['lang' => 'de']);
        $out = $a->annotate('<body><main><h2>SPF erklärt</h2><p>Mit SPF und SPF.</p><p><a href="/x">SPF</a> und <button>Barrierefreiheit</button></p><p>Barrierefreiheit hilft.</p></main></body>');

        self::assertSame(2, $a->count);
        self::assertStringContainsString('<h2>SPF erklärt</h2>', $out);
        self::assertStringContainsString('<a href="/x">SPF</a>', $out);
        self::assertStringContainsString('<button>Barrierefreiheit</button>', $out);
        self::assertSame(2, substr_count($out, 'class="gl-term"'));
        self::assertStringContainsString('popovertarget="gl-1"', $out);
        self::assertStringContainsString('href="/glossar/spf"', $out);
        self::assertSame($out, new Annotator($this->terms, ['lang' => 'de'])->annotate($out), 'applying twice changes nothing');
    }

    public function testOptOut(): void
    {
        $html = '<body><main><p data-glossary="off">SPF</p></main></body>';

        self::assertSame($html, new Annotator($this->terms)->annotate($html));
    }

    public function testSpellingsAndShortText(): void
    {
        self::assertSame(['CDN', 'CDNs', 'Content Delivery Network'], Glossary::splitVariants("CDN, CDNs\nContent Delivery Network;CDN"));
        self::assertLessThanOrEqual(Glossary::SHORT_MAX, mb_strlen(Glossary::short(str_repeat('Wort ', 80))));
    }
}
