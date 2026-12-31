<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-FileCopyrightText: 2015 Lex Vjatkin
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class SanitizeTest extends TestCase
{
    public function testSanitize(): void
    {
        $sanitize = new SimplePie_Sanitize();

        self::assertSame(
            <<<HTML
&lt;head&gt; &amp; &lt;body&gt; /\ ' === ' &amp; " === ". Sbohem bez šátečku! Тут был Лёха.
HTML
            ,
            $sanitize->sanitize(
                <<<HTML
&#60;head&#62; &amp; &lt;body&gt; /\ ' === &apos; &#38; " === &quot;. Sbohem bez šátečku! Тут был Лёха.<script>alert('XSS')</script>
HTML
                ,
                SIMPLEPIE_CONSTRUCT_MAYBE_HTML
            ),
            'XML input (with corresponding xml entities) should be cleaned and converted to utf-8 escaped HTML'
        );

        $sanitize_whitelist = new SimplePie_Sanitize();
        $sanitize_whitelist->allowed_html_attributes([
            'title', 'role',
        ]);
        $sanitize_whitelist->allowed_html_elements_with_attributes([
            'details' => ['open'],
            'summary' => [],
            'p' => [],
        ]);
        self::assertSame(
            <<<HTML
<details open="" title="Click to expand"><summary data-xyz="123" aria-hidden="false">Details</summary><p>...</p></details>
HTML
            ,
            trim(preg_replace('/\R\s+/', '', $sanitize_whitelist->sanitize(
                <<<HTML
<details open="" title="Click to expand" onmouseover="alert(1)" xyz="1">
    <summary data-xyz="123" aria-hidden="false">Details</summary>
    <x-custom>
        <p>...</p>
    </x-custom>
</details>
<iframe src="https://example.net"></iframe>
HTML
                ,
                SIMPLEPIE_CONSTRUCT_HTML
            )) ?? ''),
            'Non-whitelisted tags and attributes should be cleaned'
        );
    }

    /**
     * @return array<array{string, string}>
     */
    public static function sanitizeURLProvider(): array
    {
        return [
            'simple absolute valid a href, resolved' => [
                '<a href="/path/to/doc">link</a>',
                '<a href="http://example.com/path/to/doc">link</a>'
            ],
            'image valid fully qualified src, no change expected' => [
                '<img src="http://2.example.com/image.jpg">',
                '<img src="http://2.example.com/image.jpg">'
            ],
            'image valid relative src, resolved' => [
                '<img src="image.jpg">',
                '<img src="http://example.com/image.jpg">'
            ],
            'image valid absolute src, resolved' => [
                '<img src="/image.jpg">',
                '<img src="http://example.com/image.jpg">'
            ],
            'audio relative src, resolved, fixed' => [
                '<audio src="a.mp3" />',
                '<audio src="http://example.com/a.mp3" preload="none"></audio>'
            ],
            'audio absolute source src path, resolved, fixed' => [
                '<audio><source src="/a/b.wav" /></audio>',
                '<audio preload="none"><source src="http://example.com/a/b.wav"></audio>'
            ],
            'audio with alternative source src absolute paths, resolved, fixed' => [
                '<audio><source src="a/b.wav" /><source src="/c/d.mp3" /></audio>',
                '<audio preload="none"><source src="http://example.com/a/b.wav"><source src="http://example.com/c/d.mp3"></audio>'
            ],
            'video src relative, resolved, fixed' => [
                '<video src="./b.mpeg" />',
                '<video src="http://example.com/b.mpeg" preload="none"></video>'
            ],
            'video with alternative source src, resolved, fixed' => [
                '<video><source src="a/b.mpeg" /><source src="/c/../d.mov"></video>',
                '<video preload="none"><source src="http://example.com/a/b.mpeg"><source src="http://example.com/d.mov"></video>'
            ]
        ];
    }

    /**
     * @dataProvider sanitizeURLProvider
     */
    public function testSanitizeURLResolution(string $given, string $expected): void
    {
        $sanitize = new SimplePie_Sanitize();

        $registry = new SimplePie_Registry();
        $sanitize->set_registry($registry);

        $base = 'http://example.com/';

        $actual = $sanitize->sanitize($given, SIMPLEPIE_CONSTRUCT_HTML, $base);

        // Remove newlines for PHP 7.2 compatibility
        $expected = str_replace(["\n", "\r"], '', $expected);
        $actual = str_replace(["\n", "\r"], '', $actual);

        self::assertSame($expected, $actual);
    }

    /**
     * The cost of checking links inside nested `<math>` must not grow with the number of `<math>` around them:
     * sanitising stays proportional to the size of the content.
     */
    public function testSanitizingWhenLinksInNestedMath_takesReasonableTime(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());

        $input = str_repeat('<math>', 200) . str_repeat('<a href="javascript:x"></a>', 20000);
        $start = hrtime(true);
        $result = $sanitize->sanitize($input, SIMPLEPIE_CONSTRUCT_HTML);
        self::assertLessThan(5.0, (hrtime(true) - $start) / 1e9);
        self::assertStringNotContainsString('href="javascript:', $result);
    }

    /**
     * In MathML and SVG, `href` may sit on elements other than links, however deeply nested.
     */
    public function testSanitizeBlocksDisallowedSchemesInsideMathAndSvg(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $result = $sanitize->sanitize(
            '<math><math><mi href="javascript:a">x</mi></math><mrow href="javascript:b"><mi>y</mi></mrow></math>' .
            '<svg><a xlink:href="javascript:c">z</a></svg>',
            SIMPLEPIE_CONSTRUCT_HTML
        );
        self::assertStringContainsString('<mi href="unsafe:javascript:a">', $result);
        self::assertStringContainsString('<mrow href="unsafe:javascript:b">', $result);
        self::assertStringContainsString('<a xlink:href="unsafe:javascript:c">', $result);
    }

    /**
     * Flattening a raw text element already flattens the raw text elements nested in it:
     * their text must be kept only once, and not once per level of nesting, which would cost memory or time.
     */
    public function testSanitizeWhenRawTextElementsAreNested_flattensTheOutermostOnly(): void
    {
        if (class_exists(\Dom\HTMLDocument::class) && get_parent_class(\Dom\HTMLDocument::class) !== \DOMDocument::class) {
            self::markTestSkipped('Only the legacy (libxml) HTML parser nests raw text elements, such as `<noscript>`');
        }
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->strip_htmltags = [];
        $result = $sanitize->sanitize(
            '<noscript>a<noscript>b<noscript>c</noscript>d</noscript>e</noscript>' .
            '<xmp><p>a</p><xmp>b</xmp>c</xmp>',
            SIMPLEPIE_CONSTRUCT_HTML
        );
        self::assertStringContainsString('<noscript>abcde</noscript>', $result);
        self::assertStringContainsString('<xmp>abc</xmp>', $result);
    }

    /**
     * Flattening deeply nested raw text elements must stay proportional to the size of the content:
     * flattening each level separately would copy the text once more per level of nesting.
     */
    public function testSanitizeWhenRawTextElementsAreDeeplyNested_takesReasonableTime(): void
    {
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->strip_htmltags = [];
        // Balanced nesting, shallow enough for the legacy parser not to truncate it
        $depth = 200;
        $text = str_repeat('OKText.', 160);
        $input = '<noscript>' . str_repeat('<noscript>' . $text, $depth) . str_repeat('</noscript>', $depth) . '</noscript>';
        $start = hrtime(true);
        $result = $sanitize->sanitize($input, SIMPLEPIE_CONSTRUCT_HTML);
        self::assertLessThan(2.0, (hrtime(true) - $start) / 1e9);
        self::assertSame($depth * substr_count($text, 'OKText.'), substr_count($result, 'OKText.'), 'The text of each level must be kept exactly once');
    }

    /**
     * An XHTML construct gets no wrapping `<div>` before it is sanitised, so nothing at all may be left of it.
     * The sanitiser must then give no content, and not the document it has built around the construct:
     * a Web browser would merge the attributes of that `<html>` and `<body>` into those of the page.
     *
     * @return list<array{string,string}>
     */
    public static function provideXhtmlConstructsWithoutContentNode(): array
    {
        $atom10 = 'http://www.w3.org/2005/Atom';
        $atom03 = 'http://purl.org/atom/ns#';
        $cases = [];
        foreach (['<bo<body>dy hidden data-str-confirm="x">', '<body hidden x', '<ht<html>ml dir="rtl">', '<frameset>', '<script></script>'] as $html) {
            $escaped = htmlspecialchars($html, ENT_NOQUOTES, 'UTF-8');
            // These spellings of the type are handled as XHTML, yet the XML parser leaves their text unencoded
            $cases[] = [$atom10, "<content type=\"XHTML\">$escaped</content>"];
            $cases[] = [$atom03, "<content type=\"application/xhtml+xml\" mode=\"escaped\">$escaped</content>"];
        }
        $cases[] = [$atom10, '<content type="xhtml"><script xmlns="http://www.w3.org/1999/xhtml"></script></content>'];
        return $cases;
    }

    /**
     * @dataProvider provideXhtmlConstructsWithoutContentNode
     */
    public function testXhtmlConstructsWithoutContentNodeHaveNoContent(string $namespace, string $construct): void
    {
        $simplePie = new \SimplePie\SimplePie();
        $simplePie->enable_cache(false);
        $simplePie->set_raw_data(<<<XML
            <feed xmlns="$namespace">
                <title>Feed</title>
                <entry>
                    <id>entry-001</id>
                    $construct
                </entry>
            </feed>
            XML);
        self::assertTrue($simplePie->init());
        $item = $simplePie->get_item(0);
        self::assertNotNull($item);
        self::assertNull($item->get_content());
    }

    /**
     * @return iterable<string,array{string}> Inputs whose sanitised markup a Web browser would not read back into the same tree
     */
    public static function provideTreesNotParsedBack(): iterable
    {
        // Removed elements that hide, from the HTML parser, the open element which a start tag would otherwise close
        yield 'button in removed object' => ['<button><div><object><button></button></object></div></button>'];
        yield 'button in removed applet' => ['<button><div><applet><button></button></applet></div></button>'];
        yield 'list item in removed form' => ['<ul><li><div><form><li></li></form></div></li></ul>'];
        yield 'definition in removed listing' => ['<dl><dd><div><listing><dd></dd></listing></div></dd></dl>'];
        yield 'heading in removed font' => ['<h1><div><h1><font><h1></h1></font></h1></div></h1>'];
        // Nodes that the HTML parser moves in front of their table
        yield 'button moved out of a table' => ['<button><div><table><button></button></table></div></button>'];
        yield 'link moved out of a table' => ['<a href="https://example.net/a"><article><table><a href="https://example.net/b">b</a></table></article></a>'];
    }

    /**
     * @dataProvider provideTreesNotParsedBack
     */
    public function testSanitizeHTMLWhenTreeIsNotParsedBack_staysInItsContainer(string $input): void
    {
        if (PHP_VERSION_ID < 80400 || get_parent_class(\Dom\HTMLDocument::class) === \DOMDocument::class) {
            self::markTestSkipped('Requires the HTML5 parser of a native `Dom\HTMLDocument` (PHP 8.4+)');
        }
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->allowed_html_elements_with_attributes([
            'a' => ['href'], 'applet' => [], 'article' => [], 'button' => [], 'dd' => [], 'div' => [],
            'dl' => [], 'font' => [], 'form' => [], 'h1' => [], 'listing' => [], 'object' => [],
            'p' => [], 'table' => [], 'ul' => [], 'li' => [],
        ]);
        $sanitized = $sanitize->sanitize('<p>before</p>' . $input . '<p>after</p>', SIMPLEPIE_CONSTRUCT_HTML);
        self::assertStringStartsWith('<p>before</p>', $sanitized);
        // Embed the result in a minimal page-like context to detect stray closing tags.
        $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><main><div class="box">' . $sanitized . '</div></main>', \LIBXML_NOERROR);
        $main = $document->querySelector('main');
        self::assertInstanceOf(\Dom\Element::class, $main);
        self::assertSame('<main><div class="box">' . $sanitized . '</div></main>', $document->saveHTML($main));
        self::assertNull($main->nextSibling, 'The content must stay inside its page container');
    }

    public function testSanitizeHTMLWhenTextStartsWithLineFeeds_keepsMarkup(): void
    {
        if (PHP_VERSION_ID < 80400 || get_parent_class(\Dom\HTMLDocument::class) === \DOMDocument::class) {
            self::markTestSkipped('Requires the HTML5 parser of a native `Dom\HTMLDocument` (PHP 8.4+)');
        }
        $sanitize = new SimplePie_Sanitize();
        $sanitize->set_registry(new SimplePie_Registry());
        $sanitize->allowed_html_elements_with_attributes(['pre' => [], 'textarea' => [], 'p' => [], 'b' => []]);
        // HTML parsers drop the first line feed of these elements, which must not count as a tree that is not parsed back
        $html = "<pre>\n\n\n\n\n\n\n\ncode</pre><textarea>\n\ntext</textarea><p><b>after</b></p>";
        $sanitized = $sanitize->sanitize($html, SIMPLEPIE_CONSTRUCT_HTML);
        self::assertStringEndsWith("\ncode</pre><textarea>\ntext</textarea><p><b>after</b></p>", $sanitized);
    }
}
