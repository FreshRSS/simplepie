<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SimplePie\Parser;
use SimplePie\Registry;

class ParserTest extends TestCase
{
    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\Parser'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_Parser'));
    }

    /**
     * @return iterable<array{string, string, array<string, mixed>}>
     */
    public static function feedProvider(): iterable
    {
        yield [
            file_get_contents(dirname(__FILE__, 2) . '/data/microformats/h-feed-simple.html') ?: 'file not found',
            'https://example.com',
            [
                'child' => [
                    '' => [
                        'rss' => [
                            [
                                'attribs' => [
                                    '' => [
                                        'version' => '2.0',
                                    ],
                                ],
                                'child' => [
                                    '' => [
                                        'channel' => [
                                            [
                                                'child' => [
                                                    '' => [
                                                        'link' => [
                                                            [
                                                                'data' => 'https://example.com',
                                                            ],
                                                        ],
                                                        'image' => '',
                                                        'title' => [
                                                            [
                                                                'data' => 'Test',
                                                            ],
                                                        ],
                                                        'item' => [
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/1',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'One',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/2',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Two',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/3',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Three',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/4',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Four',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        yield [
            file_get_contents(dirname(__FILE__, 2) . '/data/microformats/h-feed-with-comments.html') ?: 'file not found',
            'https://example.com',
            [
                'child' => [
                    '' => [
                        'rss' => [
                            [
                                'attribs' => [
                                    '' => [
                                        'version' => '2.0',
                                    ],
                                ],
                                'child' => [
                                    '' => [
                                        'channel' => [
                                            [
                                                'child' => [
                                                    '' => [
                                                        'link' => [
                                                            [
                                                                'data' => 'https://example.com',
                                                            ],
                                                        ],
                                                        'image' => '',
                                                        'title' => [
                                                            [
                                                                'data' => 'Test',
                                                            ],
                                                        ],
                                                        'item' => [
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/1',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'One',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/2',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Two',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/3',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Three',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                            [
                                                                'child' => [
                                                                    '' => [
                                                                        'link' => [
                                                                            [
                                                                                'data' => 'https://example.com/4',
                                                                            ],
                                                                        ],
                                                                        'title' => [
                                                                            [
                                                                                'data' => 'Four',
                                                                            ],
                                                                        ],
                                                                        'author' => [
                                                                            [
                                                                                'data' => '<a class="h-card" href="https://example.com/author">Author Name</a>',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @dataProvider feedProvider
     *
     * @param array<string, mixed> $parsedData
     */
    public function test_parse(string $feed, string $base, array $parsedData): void
    {
        if (!function_exists('Mf2\parse')) {
            $this->markTestSkipped('Test requires Mf2 library.');
        }

        $parser = new Parser();

        $registry = new Registry();
        $parser->set_registry($registry);

        $result = $parser->parse($feed, 'UTF-8', $base);

        self::assertTrue($result);
        self::assertSame($parser->get_error_code(), null);
        self::assertSame($parser->get_error_string(), null);
        self::assertSame($parser->get_data(), $parsedData);
    }

    /**
     * @return string|null The feed description, or null when the feed fails to parse
     */
    private static function parseDescription(string $doctype, string $channel): ?string
    {
        $simplePie = new \SimplePie\SimplePie();
        $simplePie->enable_cache(false);
        $simplePie->set_raw_data('<?xml version="1.0" encoding="UTF-8"?>' . $doctype .
            '<rss version="2.0"><channel><title>T</title>' . $channel . '</channel></rss>');
        return $simplePie->init() ? $simplePie->get_description() : null;
    }

    /**
     * A feed keeps its DOCTYPE when the entities it declares cannot expand to much more than the size of the feed.
     */
    public function testParserKeepsSafeDoctype(): void
    {
        self::assertSame('Example © Ltd', self::parseDescription('<!DOCTYPE rss [<!ENTITY co "Example &#169; Ltd">]>', '<description x="&co;">&co;</description>'));
        self::assertSame(50000 * 3, strlen(self::parseDescription(
            '<!DOCTYPE rss PUBLIC "-//Example//DTD RSS//EN" "https://example.net/rss[1].dtd" [' .
            "\n<!ELEMENT rss (channel)>\n<!ATTLIST rss version CDATA #REQUIRED>\n<!-- comment -->\n<!ENTITY sep '&#95;'>" .
            '<!ENTITY unused "' . str_repeat('A', 1000) . '">]>',
            '<description>' . str_repeat('a&sep;b', 50000) . '</description>'
        ) ?? ''), 'Many references to a short entity with a longer unused declaration');
        self::assertSame(5 * 50000, strlen(self::parseDescription(
            '<!DOCTYPE rss [<!ENTITY a "' . str_repeat('A', 50000) . '">]>',
            '<description>' . str_repeat('&a;', 5) . '</description>'
        ) ?? ''), 'Few references to a long entity');
    }

    /**
     * A feed loses its DOCTYPE when the expansion of its entities or default attributes cannot be bounded before parsing
     * ("billion laughs" and the like), so that the XML parser cannot be made to use much more memory than the size of the feed.
     */
    public function testParserStripsUnsafeDoctype(): void
    {
        $long = str_repeat('A', 50000);
        self::assertNull(self::parseDescription('<!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', '<description>' . str_repeat('&a;', 100) . '</description>'), 'Entity in text');
        self::assertNull(
            self::parseDescription('<!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', str_repeat('<x y="&a;"/>', 100) . '<description>d</description>'),
            'Entity in attributes'
        );

        $nested = '<!ENTITY a0 "AAAAAAAAAA">';
        for ($i = 1; $i <= 6; $i++) {
            $nested .= '<!ENTITY a' . $i . ' "' . str_repeat('&a' . ($i - 1) . ';', 10) . '">';
        }
        self::assertNull(self::parseDescription('<!DOCTYPE rss [' . $nested . ']>', '<x y="&a6;"/><description>d</description>'), 'Nested entities');
        self::assertNull(
            self::parseDescription('<!DOCTYPE rss [<!ENTITY a "' . $long . '"><!ENTITY b "&#38;a;&#38;a;">]>', '<x y="&b;"/><description>d</description>'),
            'Nested entities with the & as a character reference'
        );
        self::assertNull(self::parseDescription('<!DOCTYPE rss [<!ENTITY % p "<!ENTITY a \'' . $long . '\'>"> %p;]>', '<description>&a;</description>'), 'Parameter entity');
        self::assertNull(
            self::parseDescription('<!DOCTYPE rss [<!ENTITY % p "p">]><!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', '<description>&a;</description>'),
            'Second DOCTYPE'
        );

        // The DOCTYPE has to be read the way the XML parser reads it: a reader that ignores quoted literals
        // would miss the nested entity `b`, hidden here by the quotes of the external identifier and of a comment
        $isSafeDoctype = new \ReflectionMethod(\SimplePie\Parser::class, 'is_safe_doctype');
        if (\PHP_VERSION_ID < 80100) {
            // ReflectionMethod::setAccessible() is required before PHP 8.1, and deprecated since PHP 8.5.
            $isSafeDoctype->setAccessible(true);
        }
        self::assertFalse($isSafeDoctype->invoke(null, '<!DOCTYPE rss SYSTEM "[<!ENTITY x \'" [<!ENTITY a "AAAAAAAAAA">' .
            '<!ENTITY b "\'> <!-- &a;&a;&a;&a;&a;&a;&a;&a;&a;&a; --> <!ENTITY y \'"><!--\'> ]>-->]><rss><x y="&b;"/></rss>'), 'Hidden nested entities');

        // Such a feed still parses, with the HTML entities in place of the declarations of its own DOCTYPE
        self::assertSame(
            'd',
            self::parseDescription('<!DOCTYPE rss [<!ATTLIST x y CDATA "' . $long . '">]>', str_repeat('<x/>', 100) . '<description>d</description>'),
            'Default attribute'
        );
        self::assertSame('é', self::parseDescription(
            '<!DOCTYPE rss [<!ENTITY % HTMLlat1 PUBLIC "-//W3C//ENTITIES Latin 1 for XHTML//EN" "xhtml-lat1.ent"> %HTMLlat1;]>',
            '<description>&eacute;</description>'
        ), 'External parameter entity');
    }
}
