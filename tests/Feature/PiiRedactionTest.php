<?php

use MuykiLabs\Guardrails\Facades\Guardrails;

it('masks PII by default', function () {
    expect(Guardrails::for('mail john@example.com')->stripPII()->guard())
        ->toBe('mail [EMAIL]');
});

it('removes PII when asked', function () {
    expect(Guardrails::for('mail john@example.com end')->stripPII([], 'remove')->guard())
        ->toBe('mail  end');
});

it('hashes PII deterministically', function () {
    $first = Guardrails::for('mail john@example.com')->stripPII([], 'hash')->guard();
    $second = Guardrails::for('mail john@example.com')->stripPII([], 'hash')->guard();

    expect($first)->toBe($second)
        ->and($first)->toContain('[[EMAIL:');
});

it('only redacts the requested PII types', function () {
    $value = Guardrails::for('mail a@b.co at 10.0.0.1')
        ->stripPII(['email'])
        ->guard();

    expect($value)->toBe('mail [EMAIL] at 10.0.0.1');
});
