<?php

namespace MuykiLabs\Guardrails\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $direction
 * @property string $guard
 * @property string|null $policy
 * @property string $severity
 * @property string|null $strategy
 * @property array<int, mixed>|null $violations
 * @property array<string, mixed>|null $meta
 * @property CarbonImmutable|null $occurred_at
 */
class GuardrailLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'violations' => 'array',
            'meta' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function getTable(): string
    {
        return config('guardrails.audit.table', 'guardrail_logs');
    }

    public function getConnectionName(): ?string
    {
        return config('guardrails.audit.connection') ?: parent::getConnectionName();
    }
}
