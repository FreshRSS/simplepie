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

    private static function parseDescription(string $doctype, string $channel): ?string
    {
        $parser = new Parser();
        $parser->set_registry(new Registry());
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . $doctype .
            '<rss version="2.0"><channel><title>T</title>' . $channel . '</channel></rss>';
        if (!$parser->parse($xml, 'UTF-8')) {
            return null;
        }
        return $parser->get_data()['child']['']['rss'][0]['child']['']['channel'][0]['child']['']['description'][0]['data'] ?? null;
    }

    public function testParserDoctypeEntityBounds(): void
    {
        self::assertSame('Example © Ltd', self::parseDescription('<!DOCTYPE rss [<!ENTITY co "Example &#169; Ltd">]>', '<description x="&co;">&co;</description>'));
        self::assertSame(5 * 50000 + 30, strlen(self::parseDescription(
            '<!DOCTYPE rss [<!ENTITY a "' . str_repeat('A', 50000) . '">]>',
            '<description>' . str_repeat('&a;', 5) . str_repeat('&lt;&gt;&amp;', 10) . '</description>'
        ) ?? ''));

        $long = str_repeat('A', 50000);
        $nested = '<!ENTITY a0 "AAAAAAAAAA">';
        for ($i = 1; $i <= 6; $i++) {
            $nested .= '<!ENTITY a' . $i . ' "' . str_repeat('&a' . ($i - 1) . ';', 10) . '">';
        }
        foreach ([
            ['<!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', '<description>' . str_repeat('&a;', 100) . '</description>'],
            ['<!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', str_repeat('<x y="&a;"/>', 100) . '<description>d</description>'],
            ['<!DOCTYPE rss [' . $nested . ']>', '<x y="&a6;"/><description>d</description>'],
            ['<!DOCTYPE rss [<!ENTITY a "' . $long . '"><!ENTITY b "&#038;a;&#x26;a;">]>', '<x y="&b;"/><description>d</description>'],
            ['<!DOCTYPE rss [<!ENTITY % p "<!ENTITY a \'' . $long . '\'>"> %p;]>', '<description>&a;</description>'],
            ['<!DOCTYPE rss [<!ENTITY % p "p">]><!DOCTYPE rss [<!ENTITY a "' . $long . '">]>', '<description>&a;</description>'],
            ['<!DOCTYPE rss SYSTEM "[<!ENTITY x \'" [<!ENTITY a "AAAAAAAAAA"><!ENTITY b "\'> <!-- &a;&a; --> <!ENTITY y \'"><!--\'> ]>-->]>', '<x y="&b;"/><description>d</description>'],
        ] as [$doctype, $channel]) {
            self::assertNull(self::parseDescription($doctype, $channel));
        }

        // Stripped unsafe DOCTYPEs without custom entity references still parse with the built-in HTML entities
        self::assertSame('d', self::parseDescription('<!DOCTYPE rss [<!ATTLIST x y CDATA "' . $long . '">]>', str_repeat('<x/>', 100) . '<description>d</description>'));
        self::assertSame('é', self::parseDescription(
            '<!DOCTYPE rss [<!ENTITY % HTMLlat1 PUBLIC "-//W3C//ENTITIES Latin 1 for XHTML//EN" "xhtml-lat1.ent"> %HTMLlat1;]>',
            '<description>&eacute;</description>'
        ));
    }
}
