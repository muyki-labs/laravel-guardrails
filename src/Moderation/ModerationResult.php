<?php

namespace MuykiLabs\Guardrails\Moderation;

class ModerationResult
{
    /**
     * @param  array<string, float>  $categories
     */
    public function __construct(
        public readonly bool $flagged,
        public readonly float $score = 0.0,
        public readonly array $categories = [],
    ) {}

    public static function safe(): self
    {
        return new self(false, 0.0);
    }

    /**
     * The categories that scored at or above the given threshold.
     *
     * @return list<string>
     */
    public function flaggedCategories(float $threshold): array
    {
        return array_keys(array_filter(
            $this->categories,
            fn (float $score): bool => $score >= $threshold,
        ));
    }
}
