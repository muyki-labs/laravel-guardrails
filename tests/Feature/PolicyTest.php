<?php

use MuykiLabs\Guardrails\Enums\GuardDirection;
use MuykiLabs\Guardrails\Exceptions\GuardrailException;
use MuykiLabs\Guardrails\Facades\Guardrails;

it('lists the configured policies', function () {
    expect(array_keys(Guardrails::policies()->all()))
        ->toContain('support-bot', 'public-form');
});

it('applies the support-bot input policy and redacts PII', function () {
    $value = Guardrails::policy('support-bot')->guard('mail me at john@example.com');

    expect($value)->toBe('mail me at [EMAIL]');
});

it('applies the support-bot output policy and blocks toxic content', function () {
    $result = Guardrails::policy('support-bot', GuardDirection::Output)
        ->check('I will kill it');

    expect($result->passed)->toBeFalse();
});

it('throws for an unknown policy', function () {
    expect(fn () => Guardrails::policy('does-not-exist'))
        ->toThrow(GuardrailException::class);
});
