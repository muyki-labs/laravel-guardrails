<?php

namespace MuykiLabs\Guardrails\Guards;

use Closure;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use MuykiLabs\Guardrails\Contracts\Guard;
use MuykiLabs\Guardrails\Support\GuardContext;
use MuykiLabs\Guardrails\Support\GuardResult;
use MuykiLabs\Guardrails\Support\Violation;

class SchemaValidationGuard implements Guard
{
    /**
     * @param  array<string, mixed>|Closure(mixed): bool  $rules
     */
    public function __construct(
        protected ValidationFactory $validator,
        protected array|Closure $rules,
    ) {}

    public function name(): string
    {
        return 'schema';
    }

    public function apply(GuardContext $context): GuardResult
    {
        $data = $this->normalize($context->value);

        if ($data === null) {
            return GuardResult::fail(null, [
                new Violation($this->name(), 'schema', 'Output is not valid JSON / structured data.'),
            ]);
        }

        if ($this->rules instanceof Closure) {
            return ($this->rules)($data)
                ? GuardResult::pass($data)
                : GuardResult::fail(null, [
                    new Violation($this->name(), 'schema', 'Output failed the schema callback.'),
                ]);
        }

        $validation = $this->validator->make($data, $this->rules);

        if (! $validation->fails()) {
            return GuardResult::pass($data);
        }

        $violations = [];

        foreach ($validation->errors()->messages() as $field => $messages) {
            foreach ($messages as $message) {
                $violations[] = new Violation(
                    guard: $this->name(),
                    type: 'schema',
                    message: $message,
                    meta: ['field' => $field],
                );
            }
        }

        return GuardResult::fail(null, $violations);
    }

    /**
     * @return array<int|string, mixed>|null
     */
    protected function normalize(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : null;
        }

        if ($value instanceof \JsonSerializable) {
            $decoded = $value->jsonSerialize();

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
