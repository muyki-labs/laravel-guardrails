<?php

use MuykiLabs\Guardrails\Support\HeuristicTokenCounter;

it('returns zero for empty text', function () {
    expect((new HeuristicTokenCounter)->count('   '))->toBe(0);
});

it('estimates tokens from characters', function () {
    // 8 characters / 4 chars-per-token = 2 tokens.
    expect((new HeuristicTokenCounter(4))->count('abcdefgh'))->toBe(2);
});

it('rounds partial tokens up', function () {
    expect((new HeuristicTokenCounter(4))->count('abcde'))->toBe(2);
});
