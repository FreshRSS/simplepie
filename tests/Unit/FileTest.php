<?php

// SPDX-FileCopyrightText: 2004-2023 Ryan Parman, Sam Sneddon, Ryan McCue
// SPDX-License-Identifier: BSD-3-Clause

declare(strict_types=1);

namespace SimplePie\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SimplePie\File;
use SimplePie\HTTP\Response;
use SimplePie\Tests\Fixtures\FileMock;
use SimplePie\Tests\Fixtures\FileProxyResolveMock;

class FileTest extends TestCase
{
    public function testNamespacedClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie\File'));
    }

    public function testClassExists(): void
    {
        self::assertTrue(class_exists('SimplePie_File'));
    }

    public function testFileExtendsResponse(): void
    {
        // @phpstan-ignore staticMethod.alreadyNarrowedType
        self::assertInstanceOf(Response::class, new FileMock(''));
    }

    /**
     * @return array<array{File}>
     */
    public static function getResponseData(): iterable
    {
        yield [new FileMock('http://example.com/feed')];
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetRequestedUriReturnsString(File $response): void
    {
        self::assertSame(
            'http://example.com/feed',
            $response->get_final_requested_uri()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetStatusCodeReturnsInt(File $response): void
    {
        self::assertSame(
            200,
            $response->get_status_code()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeadersReturnsArray(File $response): void
    {
        self::assertSame(
            ['content-type' => ['application/atom+xml']],
            $response->get_headers()
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testHasHeadersReturnsTrue(File $response): void
    {
        self::assertTrue($response->has_header('Content-Type'));
    }

    /**
     * @dataProvider getResponseData
     */
    public function testHasHeadersReturnsFalse(File $response): void
    {
        self::assertFalse($response->has_header('X-Custom-Header'));
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderReturnsArray(File $response): void
    {
        self::assertSame(
            ['application/atom+xml'],
            $response->get_header('CONTENT-TYPE')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderReturnsEmptyArray(File $response): void
    {
        self::assertSame(
            [],
            $response->get_header('X-Custom-Header')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderLineReturnsString(File $response): void
    {
        self::assertSame(
            'application/atom+xml',
            $response->get_header_line('content-Type')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetHeaderLineReturnsEmptyString(File $response): void
    {
        self::assertSame(
            '',
            $response->get_header_line('X-Custom-Header')
        );
    }

    /**
     * @dataProvider getResponseData
     */
    public function testGetBodyContentReturnsString(File $response): void
    {
        self::assertSame(
            '<?xml version="1.0" encoding="utf-8"?><feed xmlns="http://www.w3.org/2005/Atom" />',
            $response->get_body_content()
        );
    }

    /** @return iterable<string, array{string, int, ?int, string}> */
    public static function getProxyResolveData(): iterable
    {
        yield 'Adds the documented default port' => [
            'proxy.example.com',
            CURLPROXY_SOCKS5,
            null,
            'socks5://proxy.example.com:1080',
        ];
        yield 'Adds the documented default HTTPS port' => [
            'proxy.example.com',
            CURLPROXY_HTTPS,
            null,
            'https://proxy.example.com:443',
        ];
        yield 'Uses CURLOPT_PROXYPORT and drops it for the checks' => [
            'proxy.example.com',
            CURLPROXY_HTTP,
            3128,
            'http://proxy.example.com:3128',
        ];
        yield 'Keeps an explicit port and credentials' => [
            'user:pass@proxy.example.com:3128',
            CURLPROXY_HTTP,
            null,
            'http://user:pass@proxy.example.com:3128',
        ];
        yield 'Keeps an explicit IPv6 port' => [
            '[::1]:3128',
            CURLPROXY_HTTP,
            null,
            'http://[::1]:3128',
        ];
    }

    /**
     * A scheme must go to `CURLOPT_PROXYTYPE`, and an explicit port must be present,
     * because the SSRF check needs to agree with what cURL will connect to.
     * `CURLOPT_PROXYPORT` is folded into the proxy URL.
     *
     * @dataProvider getProxyResolveData
     */
    public function testProxyIsNormalizedBeforeAllowlistCheck(string $proxy, int $proxyType, ?int $proxyPort, string $expectedUrl): void
    {
        if (!function_exists('curl_exec')) {
            self::markTestSkipped('requires cURL');
        }

        $file = FileProxyResolveMock::create($proxy, $proxyType, $proxyPort);

        self::assertSame($expectedUrl, $file->resolvedUrl);
    }

    /** @return iterable<string, array{string}> */
    public static function getAmbiguousProxyData(): iterable
    {
        yield 'Scheme in the proxy URL' => ['http://proxy.example.com:3128'];
        yield 'Path' => ['localhost:9050/path/to.sock'];
        yield 'Query delimiter' => ['127.0.0.1?:6379'];
        yield 'Fragment delimiter' => ['8.8.8.8#@127.0.0.1'];
        yield 'Backslash' => ['proxy.example.com\\8.8.8.8'];
        yield 'Whitespace' => ['proxy.example .com'];
    }

    /**
     * Ambiguous proxy values are rejected instead of being (mis)parsed,
     * so that the SSRF check cannot be tricked into a different address than the one of cURL.
     *
     * @dataProvider getAmbiguousProxyData
     */
    public function testAmbiguousProxyIsRejected(string $proxy): void
    {
        if (!function_exists('curl_exec')) {
            self::markTestSkipped('requires cURL');
        }

        $file = FileProxyResolveMock::create($proxy, CURLPROXY_HTTP);

        self::assertFalse($file->success);
        self::assertNull($file->resolvedUrl);
    }

    /**
     * An option refused by cURL, here a proxy address too long for libcurl, must cancel the request,
     * instead of connecting directly to the URL.
     */
    public function testRequestIsCancelledWhenCurlRefusesAnOption(): void
    {
        if (!function_exists('curl_exec')) {
            self::markTestSkipped('requires cURL');
        }
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($server);
        $address = stream_socket_get_name($server, false);
        self::assertIsString($address);

        $file = new class ('http://' . $address . '/feed', 2, 0, [], 'SimplePie tests', false, [
            CURLOPT_PROXY => str_repeat('a', 8000001) . '@192.0.2.1:3128',
            CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
        ]) extends File {
            /**
             * @return array<string>
             */
            protected function get_curl_resolve_info(string $url)
            {
                return []; // Allowed, without CURLOPT_RESOLVE
            }
        };

        self::assertFalse($file->success);
        self::assertSame('cURL refused an option', $file->error);
        self::assertFalse(@stream_socket_accept($server, 0), 'Direct connection to the URL');
        fclose($server);
    }

    /**
     * @return iterable<array{string, bool}>
     */
    public static function getConnectionData(): iterable
    {
        yield 'Refused' => ['/refused', false];
        yield 'Allowed' => ['/allowed', true];
    }

    /**
     * The address that cURL is connected to is given to `is_curl_connection_allowed()`,
     * which can cancel the request before it is sent.
     *
     * @dataProvider getConnectionData
     */
    public function testConnectedAddressIsChecked(string $path, bool $allowed): void
    {
        if (!defined('CURLOPT_PREREQFUNCTION')) {
            self::markTestSkipped('requires PHP 8.4+ with cURL 7.80+');
        }
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($server);
        $address = stream_socket_get_name($server, false);
        self::assertIsString($address);

        // cURL connects to another address than the one of the host, like when it reads a URL differently than the checks made before
        $file = new class ('http://example.test' . $path, 1, 0, [], 'SimplePie tests', false, [
            CURLOPT_CONNECT_TO => ['example.test:80:' . $address],
        ]) extends File {
            /** @var list<string> */
            public $connections = [];

            protected function is_curl_connection_allowed(string $url, string $ip, int $port): bool
            {
                $this->connections[] = "$url $ip:$port";
                return $url === 'http://example.test/allowed';
            }
        };

        self::assertFalse($file->success); // The server does not answer
        self::assertSame(['http://example.test' . $path . ' ' . $address], $file->connections);
        if (!$allowed) {
            self::assertSame('Connection to this address is not allowed: ' . $address . ' [http://example.test/refused]', $file->error);
        }
        $client = @stream_socket_accept($server, 0);
        self::assertIsResource($client);
        stream_set_timeout($client, 0, 100000);
        self::assertSame($allowed, strpos((string) fread($client, 8192), 'GET /allowed ') === 0);
        fclose($client);
        fclose($server);
    }
}
