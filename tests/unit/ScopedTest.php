<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use VPNDetection\Pnlcs\Vendor\VPNDetection\Client;
use VPNDetection\Pnlcs\Vendor\VPNDetection\Options;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ScopedTest extends TestCase
{
    public function testTheScopedSdkSendsThroughThePanelsGuzzle(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(503), new Response(503)]));
        $stack->push(Middleware::history($history));
        $client = new Client(new Options(
            apiKey: 'test-key',
            retries: 0,
            httpClient: new GuzzleClient(['handler' => $stack]),
            cache: false,
        ));
        try {
            $client->lookup('8.8.8.8');
        } catch (Throwable) {
            // A 503 is an error to the SDK; what matters is the request it sent.
        }
        self::assertStringStartsWith('VPNDetection\\Pnlcs\\Vendor\\', $client::class);
        self::assertNotEmpty($history);
        self::assertSame('Bearer test-key', $history[0]['request']->getHeaderLine('Authorization'));
    }
}
