<?php

declare(strict_types=1);

namespace Tests;

use App\Http\Components\Oris\GuzzleClient;
use GuzzleHttp\Client;
use Override;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * Bound in place of the real client in every test: a request that reaches it would have gone to the live ORIS.
 */
class BlockedOrisGuzzleClient extends GuzzleClient
{
    #[Override]
    public function create(): Client
    {
        return new Client(['handler' => function (RequestInterface $request): never {
            // Deliberately not a GuzzleException - the app catches those and the test would pass silently
            throw new RuntimeException('Test tried to call the live ORIS API. Fake the ORIS client instead.');
        }]);
    }
}
