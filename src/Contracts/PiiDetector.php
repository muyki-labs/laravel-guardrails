<?php

namespace MuykiLabs\Guardrails\Contracts;

use MuykiLabs\Guardrails\Pii\PiiMatch;

interface PiiDetector
{
    /**
     * Find PII occurrences in the given text.
     *
     * @param  list<string>  $types  The PiiType values to look for (empty = all).
     * @return list<PiiMatch>
     */
    public function detect(string $text, array $types = []): array;
}
