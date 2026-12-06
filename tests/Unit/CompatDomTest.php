<?php

// SPDX-FileCopyrightText: 2026 Alexandre Alapetite, FreshRSS
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests of the `compat/` `Dom\` polyfill (and of the native `Dom\` classes):
 * parsing a document that declares a legacy charset in its HTML, and serialising to a legacy charset.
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
}
