<?php

// SPDX-FileCopyrightText: 2026 Alexandre Alapetite, FreshRSS
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests of the `compat/` `Dom\` polyfill (and of the native `Dom\` classes):
 * parsing a document that declares a legacy charset in its HTML or XML, and serialising to a legacy charset.
 */
class CompatDomTest extends TestCase
{
    public function testDefaultCharacterSetIsUtf8(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <p>café</p>
                HTML,
            \LIBXML_NOERROR
        );
        self::assertSame('UTF-8', $document->characterSet);
        $element = $document->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        self::assertSame('café', $element->textContent);
    }

    /** @return \Generator<string,array{0:string,1:string,2:string}> charset, UTF-8 sample, and its bytes in that charset */
    public static function provideLegacyCharsets(): \Generator
    {
        yield 'shift_jis' => ['shift_jis', '日本語', "\x93\xFA\x96\x7B\x8C\xEA"];
        yield 'windows-1251' => ['windows-1251', 'Привет', "\xCF\xF0\xE8\xE2\xE5\xF2"];
    }

    /**
     * The charset of the page is only declared in its HTML, not over HTTP, and is not UTF-8.
     * The exact `characterSet` naming diverges between the native parser (canonical `Shift_JIS`)
     * and the polyfill, so only the decoded content is asserted.
     *
     * @dataProvider provideLegacyCharsets
     */
    public function testCreateFromStringDecodesLegacyCharsetDeclaredInHtml(string $charset, string $utf8, string $legacy): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<HTML
                <!DOCTYPE html>
                <html>
                    <head><meta http-equiv="Content-Type" content="text/html; charset=$charset"><title>T</title></head>
                    <body><p>$legacy</p></body>
                </html>
                HTML,
            \LIBXML_NOERROR
        );
        $element = $document->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        self::assertSame($utf8, $element->textContent);
    }

    /**
     * Same as the HTML case, but with the legacy charset declared by the XML itself
     * (e.g. a downloaded feed), decoded by the parser.
     * The exact `characterSet` naming diverges between the native parser (canonical `Shift_JIS`)
     * and the polyfill, so only the decoded content is asserted.
     *
     * @dataProvider provideLegacyCharsets
     */
    public function testCreateFromStringDecodesLegacyCharsetDeclaredInXml(string $charset, string $utf8, string $legacy): void
    {
        $document = \Dom\XMLDocument::createFromString(
            <<<XML
                <?xml version="1.0" encoding="$charset"?>
                <rss><channel><item><title>$legacy</title></item></channel></rss>
                XML,
            \LIBXML_NOERROR
        );
        $element = $document->getElementsByTagName('title')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        self::assertSame($utf8, $element->textContent);
    }

    /**
     * Serialisation of a document with a declared legacy charset never emits a lossy replacement character.
     * (The exact representation — legacy charset bytes or UTF-8 — is an implementation detail,
     * outside what we rely on, since we serialise UTF-8 documents.)
     */
    public function testSaveHtmlDeclaredLegacyCharsetAvoidsReplacementCharacter(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <p>Привет</p>
                HTML,
            \LIBXML_NOERROR
        );
        $document->characterSet = 'windows-1251';
        $element = $document->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        $html = $document->saveHTML($element);
        self::assertNotSame('', $html);
        self::assertStringNotContainsString("\xEF\xBF\xBD", $html); // No lossy replacement character
    }

    /**
     * Same as the HTML case, but with the legacy charset declared by the XML itself.
     */
    public function testSaveXmlDeclaredLegacyCharsetAvoidsReplacementCharacter(): void
    {
        $document = \Dom\XMLDocument::createFromString(
            <<<'XML'
                <?xml version="1.0" encoding="windows-1251"?>
                <rss><channel><item><title>Привет</title></item></channel></rss>
                XML,
            \LIBXML_NOERROR
        );
        $document->characterSet = 'windows-1251';
        $element = $document->getElementsByTagName('title')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        $xml = $document->saveXML($element);
        self::assertNotSame('', $xml);
        self::assertStringNotContainsString("\xEF\xBF\xBD", $xml); // No lossy replacement character
    }

    /**
     * Consuming code sets `characterSet` to `UTF-8` right after `createFromString()`,
     * to guarantee that a document declaring a legacy charset in its XML declaration is serialised as UTF-8.
     */
    public function testSaveXmlHonoursUtf8CharacterSetGuardForLegacyCharsetDeclaredInXml(): void
    {
        // Feed as cached after download, with "Día" in ISO-8859-1
        $document = \Dom\XMLDocument::createFromString(
            <<<XML
                <?xml version="1.0" encoding="ISO-8859-1"?>
                <rss><channel><item><title>D\xEDa</title><description>D\xEDa</description></item></channel></rss>
                XML,
            \LIBXML_NOERROR
        );
        $document->characterSet = 'UTF-8';
        $element = $document->getElementsByTagName('title')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        self::assertSame('Día', $element->textContent);
        self::assertSame('<title>Día</title>', $document->saveXML($element));
    }

    /**
     * `saveHTML()` keeps attribute values inside their quotes: some values are written verbatim by the
     * legacy serialiser (comment-like and macro-like values, or with a raw `"`), and a boolean attribute
     * name inside such a value must stay part of the value, and not become markup or an attribute.
     *
     * @dataProvider provideAttributeValuesWithRawQuotes
     */
    public function testSaveHtmlKeepsAttributeValuesWithRawQuotes(string $source, string $elementName): void
    {
        $document = \Dom\HTMLDocument::createFromString($source, \LIBXML_NOERROR);
        $element = $document->getElementsByTagName($elementName)->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        $attributes = [];
        foreach ($element->attributes as $attribute) {
            $attributes[$attribute->name] = $attribute->value;
        }

        $serialised = $document->saveHTML();
        self::assertNotSame('', $serialised);
        $reparsed = \Dom\HTMLDocument::createFromString($serialised, \LIBXML_NOERROR);
        self::assertSame($document->getElementsByTagName('*')->length, $reparsed->getElementsByTagName('*')->length);
        $reparsedElement = $reparsed->getElementsByTagName($elementName)->item(0);
        self::assertInstanceOf(\Dom\Element::class, $reparsedElement);
        $reparsedAttributes = [];
        foreach ($reparsedElement->attributes as $attribute) {
            $reparsedAttributes[$attribute->name] = $attribute->value;
        }
        self::assertSame($attributes, $reparsedAttributes);
    }

    /** @return \Generator<string,array{0:string,1:string}> document source, and the name of its element */
    public static function provideAttributeValuesWithRawQuotes(): \Generator
    {
        yield 'raw > in a comment-like value' => ['<p title="<!-- disabled ><form action=x><button>y</button>-->">z</p>', 'p'];
        yield 'raw > in a macro-like value' => ['<p title="&{ disabled ><form action=x><button>y</button> }">z</p>', 'p'];
        yield 'raw double quote in a value' => ['<a title=\'="\' lang="x open onclick=alert(1) id=z">z</a>', 'a'];
    }

    /** @return \Generator<string,array{0:string,1:string}> document source, and its expected text content */
    public static function provideEncodingBoms(): \Generator
    {
        // A UTF-8 BOM wins over the contradicting declaration,
        // which legacy libxml (< 2.14) would otherwise honour instead of the BOM.
        yield 'UTF-8 BOM with contradicting declaration' => [
            "\xEF\xBB\xBF" . <<<'HTML'
                <!DOCTYPE html><html><head><meta charset="iso-8859-1"></head><body>café</body></html>
                HTML,
            'café',
        ];
        // The UTF-16 payloads are the bytes of "café", which cannot be expressed in a nowdoc.
        yield 'UTF-16LE BOM' => [
            "\xFF\xFE" . "\x63\x00\x61\x00\x66\x00\xE9\x00",
            'café',
        ];
        yield 'UTF-16BE BOM' => [
            "\xFE\xFF" . "\x00\x63\x00\x61\x00\x66\x00\xE9",
            'café',
        ];
    }

    /**
     * An encoding BOM is honoured by the parser, provided it stays first:
     * the polyfill never prepends anything before it.
     *
     * @dataProvider provideEncodingBoms
     */
    public function testCreateFromStringHonoursEncodingBom(string $source, string $expected): void
    {
        $document = \Dom\HTMLDocument::createFromString($source, \LIBXML_NOERROR);
        $body = $document->getElementsByTagName('body')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $body);
        self::assertSame($expected, $body->textContent);
    }

    /**
     * Only real encoding declarations (`<meta charset>`, or XML declarations) are sniffed,
     * not e.g. a `data-charset` attribute or a `?charset=` URL parameter:
     * in particular, no conversion to latin-2 (`Ł`, `Ľ`) occurs.
     * (The exact decoding of undeclared bytes is an implementation detail,
     * outside what we rely on, since we always provide already-converted UTF-8.)
     */
    public function testCreateFromStringIgnoresEncodingDecoys(): void
    {
        $bytes = "\xA3 \xA5"; // Undeclared bytes, not representable inside a heredoc
        $document = \Dom\HTMLDocument::createFromString(
            <<<HTML
                <!DOCTYPE html>
                <html>
                    <head><meta data-charset="iso-8859-2"></head>
                    <body><p>caf $bytes</p><a href="?charset=iso-8859-2">l</a></body>
                </html>
                HTML,
            \LIBXML_NOERROR
        );
        $element = $document->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $element);
        self::assertStringNotContainsString('Ł', $element->textContent);
        self::assertStringNotContainsString('Ľ', $element->textContent);
    }

    /**
     * Outside SVG and MathML, `<image>` is parsed as `<img>`, a void element,
     * so the content after it stays a sibling instead of becoming its child.
     */
    public function testCreateFromStringRenamesImageToImg(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <p><image src="a.jpg" srcset="a.jpg 100w, b.jpg 200w">after <b>bold</b></p>
                <svg><image href="s.png"/></svg>
                <math><image/></math>
                HTML,
            \LIBXML_NOERROR
        );
        $images = $document->getElementsByTagName('img');
        self::assertSame(1, $images->length);
        $img = $images->item(0);
        self::assertInstanceOf(\Dom\Element::class, $img);
        self::assertSame('a.jpg', $img->getAttribute('src'));
        self::assertSame('a.jpg 100w, b.jpg 200w', $img->getAttribute('srcset'));
        self::assertNull($img->firstChild);
        $next = $img->nextSibling;
        self::assertNotNull($next);
        self::assertSame('after ', $next->textContent);
        self::assertSame(2, $document->getElementsByTagName('image')->length);
    }

    /**
     * `innerHTML` of an `HTMLElement` is the serialisation of the children of the element,
     * like `saveHTML()` of the element stripped from its own tags.
     */
    public function testElementInnerHtmlHtmlDocument(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <!DOCTYPE html><html><body><p class="a">oné</p><p title="b">two</p><div>three<span>&amp;</span><b>four<i>six</i></b></div></body></html>
                HTML,
            \LIBXML_NOERROR
        );
        $body = $document->getElementsByTagName('body')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $body);
        self::assertTrue(isset($body->innerHTML));
        self::assertSame(3, $body->childNodes->length);
        self::assertSame(
            '<p class="a">oné</p><p title="b">two</p><div>three<span>&amp;</span><b>four<i>six</i></b></div>',
            $body->innerHTML
        );
        $div = $document->getElementsByTagName('div')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $div);
        self::assertSame('three<span>&amp;</span><b>four<i>six</i></b>', $div->innerHTML);
        $bold = $document->getElementsByTagName('b')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $bold);
        self::assertSame('four<i>six</i>', $bold->innerHTML);
        self::assertSame(
            substr($document->saveHTML($body), strlen('<body>'), -strlen('</body>')),
            $body->innerHTML
        );
    }

    /**
     * `innerHTML` of elements whose serialization requires care: an attribute value with
     * a raw `>` (which some legacy serialisers keep unescaped in the start tag), whitespace,
     * empty and void elements.
     */
    public function testElementInnerHtmlHtmlDocumentOwnTags(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <!DOCTYPE html><html><body><div id="a" title="raw > into">' quo &gt;  <p></p><!--c--><b>old</b></div><div></div><br></body></html>
                HTML,
            \LIBXML_NOERROR
        );
        $div = $document->getElementsByTagName('div')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $div);
        self::assertSame(
            "' quo &gt;  <p></p><!--c--><b>old</b>",
            $div->innerHTML
        );

        $empty = $document->getElementsByTagName('div')->item(1);
        self::assertInstanceOf(\Dom\HTMLElement::class, $empty);
        self::assertSame('', $empty->innerHTML);
        $br = $document->getElementsByTagName('br')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $br);
        self::assertSame('', $br->innerHTML);
    }

    /**
     * `innerHTML` of an element of an `XMLDocument` is the XML serialisation of its children,
     * and elements of XML documents are not `HTMLElement`.
     */
    public function testElementInnerHtmlXmlDocument(): void
    {
        $document = \Dom\XMLDocument::createFromString(
            <<<'XML'
                <rss><channel><title>Día</title><item/></channel></rss>
                XML,
            \LIBXML_NOERROR
        );
        $channel = $document->getElementsByTagName('channel')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $channel);
        self::assertNotInstanceOf(\Dom\HTMLElement::class, $channel);
        self::assertSame('<title>Día</title><item/>', $channel->innerHTML);

        $item = $document->getElementsByTagName('item')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $item);
        self::assertSame('', $item->innerHTML);
    }

    /**
     * `firstElementChild` skips leading text and comment nodes, is the only child element otherwise,
     * and is null (and not `isset()`) without element children.
     * The polyfill `__get()` case is only exercised on PHP 7.4, which lacks the native
     * property of the parent `\DOMElement`; on PHP 8.0+ the real property preempts the magic method.
     */
    public function testElementFirstElementChildXmlDocument(): void
    {
        $document = \Dom\XMLDocument::createFromString(
            <<<'XML'
                <rss><channel><!--c-->text<item><title>one</title></item><item attr="b"/></channel></rss>
                XML,
            \LIBXML_NOERROR
        );
        $channel = $document->getElementsByTagName('channel')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $channel);
        $first = $channel->firstElementChild;
        self::assertInstanceOf(\Dom\Element::class, $first);
        self::assertSame('item', $first->nodeName);
        $title = $first->firstElementChild;
        self::assertInstanceOf(\Dom\Element::class, $title);
        self::assertSame('one', $title->textContent);
        self::assertTrue(isset($channel->firstElementChild));

        $item = $document->getElementsByTagName('item')->item(1);
        self::assertInstanceOf(\Dom\Element::class, $item);
        self::assertNull($item->firstElementChild);
        self::assertFalse(isset($item->firstElementChild));
    }

    /**
     * Same as above, with the `HTMLElement` of `HTMLDocument`, including a void element without children.
     */
    public function testElementFirstElementChildHtmlDocument(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            <<<'HTML'
                <!DOCTYPE html><html><body><!--c--><p>one</p>text<p>two</p><br></body></html>
                HTML,
            \LIBXML_NOERROR
        );
        $body = $document->getElementsByTagName('body')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $body);
        $first = $body->firstElementChild;
        self::assertInstanceOf(\Dom\HTMLElement::class, $first);
        self::assertSame('p', $first->localName);
        self::assertSame('one', $first->textContent);

        $br = $document->getElementsByTagName('br')->item(0);
        self::assertInstanceOf(\Dom\HTMLElement::class, $br);
        self::assertNull($br->firstElementChild);
    }

    /**
     * The legacy serialiser emits an end tag for void elements such as `<source>`, and the polyfill must drop:
     * such a stray `</source>` would otherwise close its `<audio>` container in a Web browser.
     */
    public function testSaveHtmlWhenVoidElement_hasNoEndTag(): void
    {
        $document = \Dom\HTMLDocument::createFromString(
            '<audio><source src="https://example.net/a.mp3" type="audio/mpeg"></audio>',
            \LIBXML_NOERROR
        );
        $audio = $document->getElementsByTagName('audio')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $audio);
        self::assertSame('<audio><source src="https://example.net/a.mp3" type="audio/mpeg"></audio>', $document->saveHtml($audio));
    }

    /**
     * On PHP < 8.4, the legacy serialiser writes `<!-- -->` inside an attribute value unescaped,
     * and cleaning up its output must stay linear when many raw `<br` come before the next `>`.
     */
    public function testSaveHtmlWhenManyVoidElementNamesInAttribute_takesLinearTime(): void
    {
        if (class_exists(\Dom\HTMLDocument::class) && get_parent_class(\Dom\HTMLDocument::class) !== \DOMDocument::class) {
            self::markTestSkipped('The legacy serialiser and the cleanup of its output only exist under PHP < 8.4');
        }
        $html = '<p title="<!-- ' . str_repeat('<br', 100000) . ' -->">Hello</p>';
        $document = \Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR);
        $p = $document->getElementsByTagName('p')->item(0);
        self::assertInstanceOf(\Dom\Element::class, $p);
        $start = microtime(true);
        $saved = $document->saveHtml($p);
        self::assertLessThan(2.0, microtime(true) - $start);
        self::assertStringContainsString('Hello</p>', $saved);
    }
}
