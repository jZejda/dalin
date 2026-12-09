<?php

declare(strict_types=1);

use App\Enums\UserParamType;
use App\Models\User;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    config()->set('site-config.club.user_credit_limit', -500);
});

function renderCreditCallout(float $balance): string
{
    $user = User::factory()->create();
    $user->setParam(UserParamType::UserActualBalance, $balance);

    return Blade::render('<x-credit-balance-callout :user="$user" />', ['user' => $user]);
}

it('shows nothing for a non-negative balance', function (): void {
    expect(trim(renderCreditCallout(0)))->toBe('');
});

it('warns about a negative balance above the limit', function (): void {
    expect(renderCreditCallout(-100))
        ->toContain(__('user-credit.balance_warning.negative', ['balance' => -100]))
        ->toContain('fi-color-warning');
});

it('says that entries are blocked from the limit down', function (float $balance): void {
    expect(renderCreditCallout($balance))
        ->toContain(__('user-credit.balance_warning.blocked', ['balance' => $balance]))
        ->toContain('fi-color-danger');
})->with([-500.0, -7928.0]);
