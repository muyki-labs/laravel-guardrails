<?php

use MuykiLabs\Guardrails\Facades\Guardrails;

it('flags toxic content', function () {
    $result = Guardrails::for('I will kill the process')->blockToxic()->check();

    expect($result->passed)->toBeFalse()
        ->and($result->violations[0]->guard)->toBe('moderation');
});

it('passes safe content', function () {
    expect(Guardrails::for('have a lovely day')->blockToxic()->check()->passed)->toBeTrue();
});

it('passes everything when the null driver is used', function () {
    config()->set('guardrails.moderation.driver', 'null');

    expect(Guardrails::for('I will kill the process')->blockToxic()->check()->passed)->toBeTrue();
});
