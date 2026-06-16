<?php

namespace MuykiLabs\Guardrails\Audit;

use Illuminate\Support\Manager;
use MuykiLabs\Guardrails\Contracts\AuditStore;

class AuditManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('guardrails.audit.driver', 'database');
    }

    public function store(?string $name = null): AuditStore
    {
        return $this->driver($name);
    }

    public function enabled(): bool
    {
        return (bool) $this->config->get('guardrails.audit.enabled', false);
    }

    protected function createDatabaseDriver(): AuditStore
    {
        return new DatabaseAuditStore;
    }

    protected function createLogDriver(): AuditStore
    {
        $channel = $this->config->get('guardrails.audit.log_channel');

        return new LogAuditStore(
            $this->container->make('log')->channel($channel),
        );
    }

    protected function createNullDriver(): AuditStore
    {
        return new NullAuditStore;
    }
}
