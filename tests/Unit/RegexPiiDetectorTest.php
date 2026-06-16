<?php

use MuykiLabs\Guardrails\Enums\PiiType;
use MuykiLabs\Guardrails\Pii\RegexPiiDetector;

function detector(): RegexPiiDetector
{
    return new RegexPiiDetector(config('guardrails.pii.patterns'));
}

it('detects email addresses', function () {
    $matches = detector()->detect('write to john.doe@example.com today', ['email']);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->type)->toBe(PiiType::Email)
        ->and($matches[0]->value)->toBe('john.doe@example.com');
});

it('accepts a Luhn-valid credit card and rejects an invalid one', function () {
    expect(detector()->detect('card 4111 1111 1111 1111', ['credit_card']))->toHaveCount(1);
    expect(detector()->detect('card 4111 1111 1111 1112', ['credit_card']))->toHaveCount(0);
});

it('accepts a valid TCKN and rejects an invalid one', function () {
    expect(detector()->detect('tckn 10000000146', ['tckn']))->toHaveCount(1);
    expect(detector()->detect('tckn 12345678901', ['tckn']))->toHaveCount(0);
});

it('detects IPv4 addresses', function () {
    $matches = detector()->detect('server at 192.168.1.10 is down', ['ip']);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->value)->toBe('192.168.1.10');
});

it('only returns the requested types', function () {
    $matches = detector()->detect('mail a@b.co from 10.0.0.1', ['email']);

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->type)->toBe(PiiType::Email);
});
