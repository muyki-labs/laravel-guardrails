<?php

namespace MuykiLabs\Guardrails\Moderation;

use Illuminate\Support\Manager;
use MuykiLabs\Guardrails\Contracts\Moderator;

class ModerationManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('guardrails.moderation.driver', 'heuristic');
    }

    public function moderator(?string $name = null): Moderator
    {
        return $this->driver($name);
    }

    public function threshold(): float
    {
        return (float) $this->config->get('guardrails.moderation.threshold', 0.5);
    }

    protected function createHeuristicDriver(): Moderator
    {
        return new HeuristicModerator(
            $this->config->get('guardrails.moderation.terms', []),
            $this->threshold(),
        );
    }

    protected function createNullDriver(): Moderator
    {
        return new NullModerator;
    }
}
