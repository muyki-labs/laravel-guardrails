<?php

namespace MuykiLabs\Guardrails\Injection;

use MuykiLabs\Guardrails\Contracts\InjectionDetector;

class HeuristicInjectionDetector implements InjectionDetector
{
    /**
     * @param  list<string>  $phrases
     */
    public function __construct(
        protected array $phrases,
        protected float $threshold = 0.5,
    ) {}

    public function detect(string $text): InjectionResult
    {
        $haystack = mb_strtolower($text);
        $reasons = [];

        foreach ($this->phrases as $phrase) {
            if (str_contains($haystack, mb_strtolower($phrase))) {
                $reasons[] = $phrase;
            }
        }

        if ($reasons === []) {
            return InjectionResult::clean();
        }

        // Each matched phrase contributes to the score; a single strong match
        // is enough to cross a 0.5 threshold.
        $score = min(1.0, 0.5 + (count($reasons) - 1) * 0.25);

        return new InjectionResult(
            detected: $score >= $this->threshold,
            score: $score,
            reasons: $reasons,
        );
    }
}
