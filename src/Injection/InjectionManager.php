<?php

namespace MuykiLabs\Guardrails\Injection;

use Illuminate\Support\Manager;
use MuykiLabs\Guardrails\Contracts\InjectionDetector;

class InjectionManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('guardrails.injection.driver', 'heuristic');
    }

    public function detector(?string $name = null): InjectionDetector
    {
        return $this->driver($name);
    }

    public function threshold(): float
    {
        return (float) $this->config->get('guardrails.injection.threshold', 0.5);
    }

    protected function createHeuristicDriver(): InjectionDetector
    {
        return new HeuristicInjectionDetector(
            $this->config->get('guardrails.injection.phrases', []),
            $this->threshold(),
        );
    }
}
