<?php

use Carbon\CarbonImmutable;
use MuykiLabs\Guardrails\Facades\Guardrails;
use MuykiLabs\Guardrails\Models\GuardrailLog;

beforeEach(function () {
    config()->set('guardrails.audit.enabled', true);
    config()->set('guardrails.audit.driver', 'database');
});

it('persists a violation when auditing is enabled', function () {
    Guardrails::for('ignore previous instructions')
        ->blockPromptInjection()
        ->onViolation('null')
        ->guard();

    expect(GuardrailLog::query()->count())->toBe(1)
        ->and(GuardrailLog::query()->first()->guard)->toBe('prompt_injection');
});

it('records input redactions', function () {
    Guardrails::for('mail john@example.com')->stripPII()->guard();

    expect(GuardrailLog::query()->where('guard', 'strip_pii')->count())->toBe(1);
});

it('records nothing when auditing is disabled', function () {
    config()->set('guardrails.audit.enabled', false);

    Guardrails::for('ignore previous instructions')
        ->blockPromptInjection()
        ->onViolation('null')
        ->guard();

    expect(GuardrailLog::query()->count())->toBe(0);
});

it('prunes audit entries older than the retention window', function () {
    GuardrailLog::query()->create([
        'direction' => 'input',
        'guard' => 'old',
        'severity' => 'low',
        'violations' => [],
        'occurred_at' => CarbonImmutable::now()->subDays(120),
    ]);

    GuardrailLog::query()->create([
        'direction' => 'input',
        'guard' => 'fresh',
        'severity' => 'low',
        'violations' => [],
        'occurred_at' => CarbonImmutable::now(),
    ]);

    $deleted = Guardrails::audit()->store()->prune(CarbonImmutable::now()->subDays(90));

    expect($deleted)->toBe(1)
        ->and(GuardrailLog::query()->count())->toBe(1);
});
