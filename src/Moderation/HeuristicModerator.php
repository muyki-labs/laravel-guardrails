<?php

namespace MuykiLabs\Guardrails\Moderation;

use MuykiLabs\Guardrails\Contracts\Moderator;

class HeuristicModerator implements Moderator
{
    /**
     * @param  list<string>  $terms
     */
    public function __construct(
        protected array $terms,
        protected float $threshold = 0.5,
    ) {}

    public function moderate(string $text): ModerationResult
    {
        $haystack = mb_strtolower($text);
        $categories = [];

        foreach ($this->terms as $term) {
            if (str_contains($haystack, mb_strtolower($term))) {
                $categories[$term] = 1.0;
            }
        }

        if ($categories === []) {
            return ModerationResult::safe();
        }

        return new ModerationResult(
            flagged: true,
            score: 1.0,
            categories: $categories,
        );
    }
}
