<?php

namespace MuykiLabs\Guardrails\Pii;

use Illuminate\Contracts\Cache\Repository;
use MuykiLabs\Guardrails\Enums\RedactionStrategy;
use MuykiLabs\Guardrails\Support\Violation;

class Redactor
{
    /**
     * @param  array<string, mixed>  $vault  Token vault config (store/prefix/ttl).
     */
    public function __construct(
        protected ?Repository $cache = null,
        protected array $vault = [],
    ) {}

    /**
     * Apply a redaction strategy to every match found in the text.
     *
     * Matches are replaced from right to left so earlier offsets stay valid.
     *
     * @param  list<PiiMatch>  $matches
     */
    public function redact(string $text, array $matches, RedactionStrategy $strategy): string
    {
        $ordered = $matches;
        usort($ordered, fn (PiiMatch $a, PiiMatch $b): int => $b->offset <=> $a->offset);

        foreach ($ordered as $match) {
            $replacement = $this->replacement($match, $strategy);

            $text = substr_replace($text, $replacement, $match->offset, $match->length());
        }

        return $text;
    }

    /**
     * Restore values previously replaced by the "tokenize" strategy.
     */
    public function restore(string $text): string
    {
        if ($this->cache === null) {
            return $text;
        }

        return (string) preg_replace_callback(
            '/\[\[(?<type>[A-Z]+):(?<token>[a-f0-9]{12})\]\]/',
            function (array $m): string {
                $original = $this->cache?->get($this->vaultKey($m['token']));

                return is_string($original) ? $original : $m[0];
            },
            $text,
        );
    }

    protected function replacement(PiiMatch $match, RedactionStrategy $strategy): string
    {
        return match ($strategy) {
            RedactionStrategy::Mask => '['.$match->type->label().']',
            RedactionStrategy::Remove => '',
            RedactionStrategy::Hash => '[['.$match->type->label().':'.substr(hash('sha256', $match->value), 0, 12).']]',
            RedactionStrategy::Tokenize => $this->tokenize($match),
        };
    }

    protected function tokenize(PiiMatch $match): string
    {
        $token = substr(hash('sha256', $match->value), 0, 12);

        if ($this->cache !== null) {
            $ttl = $this->vault['ttl'] ?? null;
            $key = $this->vaultKey($token);

            if ($ttl !== null) {
                $this->cache->put($key, $match->value, (int) $ttl);
            } else {
                $this->cache->forever($key, $match->value);
            }
        }

        return '[['.$match->type->label().':'.$token.']]';
    }

    protected function vaultKey(string $token): string
    {
        $prefix = $this->vault['prefix'] ?? 'guardrails_pii';

        return $prefix.':'.$token;
    }

    /**
     * Build a Violation describing redacted matches (for events/audit).
     *
     * @param  list<PiiMatch>  $matches
     */
    public static function violation(string $guard, array $matches): Violation
    {
        $types = array_values(array_unique(array_map(
            fn (PiiMatch $match): string => $match->type->value,
            $matches,
        )));

        return new Violation(
            guard: $guard,
            type: 'pii',
            message: 'Detected PII: '.implode(', ', $types),
            matches: array_map(fn (PiiMatch $match): array => $match->toArray(), $matches),
        );
    }
}
