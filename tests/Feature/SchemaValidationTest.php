<?php

use MuykiLabs\Guardrails\Facades\Guardrails;

it('passes a JSON string that matches the rules', function () {
    $json = json_encode(['name' => 'Ada', 'age' => 36]);

    $result = Guardrails::for($json)
        ->validateSchema(['name' => 'required|string', 'age' => 'required|integer'])
        ->check();

    expect($result->passed)->toBeTrue()
        ->and($result->value)->toBe(['name' => 'Ada', 'age' => 36]);
});

it('fails JSON that violates the rules', function () {
    $json = json_encode(['name' => 'Ada']);

    $result = Guardrails::for($json)
        ->validateSchema(['name' => 'required', 'age' => 'required|integer'])
        ->check();

    expect($result->passed)->toBeFalse()
        ->and($result->violations[0]->type)->toBe('schema');
});

it('fails when the value is not valid JSON', function () {
    $result = Guardrails::for('not-json')
        ->validateSchema(['name' => 'required'])
        ->check();

    expect($result->passed)->toBeFalse();
});

it('supports a closure schema', function () {
    $result = Guardrails::for(['items' => [1, 2, 3]])
        ->validateSchema(fn (array $data): bool => count($data['items'] ?? []) === 3)
        ->check();

    expect($result->passed)->toBeTrue();
});
