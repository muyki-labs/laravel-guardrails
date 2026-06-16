<?php

namespace MuykiLabs\Guardrails\Pii;

use Illuminate\Support\Manager;
use MuykiLabs\Guardrails\Contracts\PiiDetector;

class PiiManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('guardrails.pii.driver', 'regex');
    }

    public function detector(?string $name = null): PiiDetector
    {
        return $this->driver($name);
    }

    public function redactor(): Redactor
    {
        $vault = $this->config->get('guardrails.pii.token_vault', []);

        $cache = $this->container->make('cache')->store($vault['store'] ?? null);

        return new Redactor($cache, $vault);
    }

    protected function createRegexDriver(): PiiDetector
    {
        return new RegexPiiDetector(
            $this->config->get('guardrails.pii.patterns', []),
        );
    }
}
