<?php

namespace MuykiLabs\Guardrails\Facades;

use Illuminate\Support\Facades\Facade;
use MuykiLabs\Guardrails\GuardrailsManager;

/**
 * @method static \MuykiLabs\Guardrails\Support\GuardPipeline for(mixed $value, \MuykiLabs\Guardrails\Enums\GuardDirection $direction = \MuykiLabs\Guardrails\Enums\GuardDirection::Input)
 * @method static \MuykiLabs\Guardrails\Support\GuardPipeline policy(string $name, \MuykiLabs\Guardrails\Enums\GuardDirection $direction = \MuykiLabs\Guardrails\Enums\GuardDirection::Input)
 * @method static \MuykiLabs\Guardrails\Support\GuardedCall pipe(callable $llm)
 * @method static \MuykiLabs\Guardrails\GuardrailsManager extend(string $name, \Closure $factory)
 * @method static \MuykiLabs\Guardrails\Contracts\Guard makeGuard(string $name, array<string, mixed> $options = [])
 * @method static \MuykiLabs\Guardrails\Enums\ViolationStrategy defaultStrategy()
 * @method static \MuykiLabs\Guardrails\Pii\PiiManager pii()
 * @method static \MuykiLabs\Guardrails\Moderation\ModerationManager moderation()
 * @method static \MuykiLabs\Guardrails\Injection\InjectionManager injection()
 * @method static \MuykiLabs\Guardrails\Audit\AuditManager audit()
 * @method static \MuykiLabs\Guardrails\Policies\PolicyRepository policies()
 *
 * @see GuardrailsManager
 */
class Guardrails extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GuardrailsManager::class;
    }
}
