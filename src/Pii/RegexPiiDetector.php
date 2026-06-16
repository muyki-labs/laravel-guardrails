<?php

namespace MuykiLabs\Guardrails\Pii;

use MuykiLabs\Guardrails\Contracts\PiiDetector;
use MuykiLabs\Guardrails\Enums\PiiType;

class RegexPiiDetector implements PiiDetector
{
    /**
     * @param  array<string, string>  $patterns  Map of PiiType value => regex.
     */
    public function __construct(
        protected array $patterns,
    ) {}

    public function detect(string $text, array $types = []): array
    {
        $matches = [];

        foreach ($this->patterns as $type => $pattern) {
            $piiType = PiiType::tryFrom($type);

            if ($piiType === null) {
                continue;
            }

            if ($types !== [] && ! in_array($type, $types, true)) {
                continue;
            }

            if (preg_match_all($pattern, $text, $found, PREG_OFFSET_CAPTURE) === false) {
                continue;
            }

            foreach ($found[0] as $match) {
                [$value, $offset] = $match;

                if (! $this->isValid($piiType, $value)) {
                    continue;
                }

                $matches[] = new PiiMatch($piiType, $value, (int) $offset);
            }
        }

        return $this->dropOverlaps($matches);
    }

    /**
     * Keep only non-overlapping matches (longest wins) so different patterns
     * matching the same span do not corrupt redaction offsets.
     *
     * @param  list<PiiMatch>  $matches
     * @return list<PiiMatch>
     */
    protected function dropOverlaps(array $matches): array
    {
        usort($matches, function (PiiMatch $a, PiiMatch $b): int {
            return $a->offset <=> $b->offset ?: $b->length() <=> $a->length();
        });

        $kept = [];
        $cursor = -1;

        foreach ($matches as $match) {
            if ($match->offset <= $cursor) {
                continue;
            }

            $kept[] = $match;
            $cursor = $match->offset + $match->length() - 1;
        }

        return $kept;
    }

    /**
     * Reduce false positives for types that have a checksum or structure.
     */
    protected function isValid(PiiType $type, string $value): bool
    {
        return match ($type) {
            PiiType::CreditCard => $this->passesLuhn($value),
            PiiType::Tckn => $this->isValidTckn($value),
            default => true,
        };
    }

    protected function passesLuhn(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        $length = strlen($digits);

        if ($length < 13 || $length > 19) {
            return false;
        }

        $sum = 0;
        $alternate = false;

        for ($i = $length - 1; $i >= 0; $i--) {
            $digit = (int) $digits[$i];

            if ($alternate) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $alternate = ! $alternate;
        }

        return $sum % 10 === 0;
    }

    /**
     * Validate a Turkish national identification number (TCKN).
     */
    protected function isValidTckn(string $value): bool
    {
        if (strlen($value) !== 11 || $value[0] === '0') {
            return false;
        }

        $digits = array_map('intval', str_split($value));

        $oddSum = $digits[0] + $digits[2] + $digits[4] + $digits[6] + $digits[8];
        $evenSum = $digits[1] + $digits[3] + $digits[5] + $digits[7];

        $tenth = (($oddSum * 7) - $evenSum) % 10;

        if ($tenth < 0) {
            $tenth += 10;
        }

        if ($tenth !== $digits[9]) {
            return false;
        }

        $eleventh = array_sum(array_slice($digits, 0, 10)) % 10;

        return $eleventh === $digits[10];
    }
}
