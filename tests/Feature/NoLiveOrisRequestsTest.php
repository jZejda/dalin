<?php

declare(strict_types=1);

use App\Services\OrisApiService;
use App\Services\SiChips\OrisSiClient;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;

it('has no ORIS club key by default', function (): void {
    expect((new OrisSiClient())->isConfigured())->toBeFalse();
});

it('blocks Guzzle requests to the live ORIS', function (): void {
    config(['site-config.oris_credentials.general.clubkey' => 'test-key', 'demo.enabled' => false]);

    expect(fn () => (new OrisSiClient())->clubMembers(true))
        ->toThrow(RuntimeException::class, 'Test tried to call the live ORIS API');
});

it('blocks unfaked Http requests', function (): void {
    expect(fn () => Http::get(OrisApiService::ORIS_API_URL))->toThrow(StrayRequestException::class);
});
