<?php

use Illuminate\Support\Facades\Cache;
use MuykiLabs\Guardrails\Enums\PiiType;
use MuykiLabs\Guardrails\Enums\RedactionStrategy;
use MuykiLabs\Guardrails\Pii\PiiMatch;
use MuykiLabs\Guardrails\Pii\Redactor;

it('masks a match with a labelled placeholder', function () {
    $redactor = new Redactor;
    $text = 'email a@b.co now';
    $matches = [new PiiMatch(PiiType::Email, 'a@b.co', strpos($text, 'a@b.co'))];

    expect($redactor->redact($text, $matches, RedactionStrategy::Mask))
        ->toBe('email [EMAIL] now');
});

it('removes a match entirely', function () {
    $redactor = new Redactor;
    $text = 'email a@b.co now';
    $matches = [new PiiMatch(PiiType::Email, 'a@b.co', strpos($text, 'a@b.co'))];

    expect($redactor->redact($text, $matches, RedactionStrategy::Remove))
        ->toBe('email  now');
});

it('tokenizes reversibly via the cache vault', function () {
    $redactor = new Redactor(Cache::store('array'), ['prefix' => 'guardrails_pii']);
    $text = 'email a@b.co now';
    $matches = [new PiiMatch(PiiType::Email, 'a@b.co', strpos($text, 'a@b.co'))];

    $tokenized = $redactor->redact($text, $matches, RedactionStrategy::Tokenize);

    expect($tokenized)->not->toContain('a@b.co')
        ->and($redactor->restore($tokenized))->toBe($text);
});

it('redacts multiple matches without corrupting offsets', function () {
    $redactor = new Redactor;
    $text = 'a@b.co and c@d.co';
    $matches = [
        new PiiMatch(PiiType::Email, 'a@b.co', 0),
        new PiiMatch(PiiType::Email, 'c@d.co', strpos($text, 'c@d.co')),
    ];

    expect($redactor->redact($text, $matches, RedactionStrategy::Mask))
        ->toBe('[EMAIL] and [EMAIL]');
});
