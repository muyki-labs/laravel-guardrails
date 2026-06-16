<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Violation Strategy
    |--------------------------------------------------------------------------
    |
    | What happens when a guard reports a violation and the pipeline does not
    | override the behaviour with onViolation(). One of:
    |
    |   "throw"  - throw a GuardrailViolation exception (default, fail closed)
    |   "redact" - return the sanitized value produced by the guards
    |   "retry"  - (LLM wrapper only) re-run the call up to the retry limit
    |   "null"   - return null instead of the offending value
    |
    */

    'default_strategy' => env('GUARDRAILS_STRATEGY', 'throw'),

    /*
    |--------------------------------------------------------------------------
    | PII Detection & Redaction
    |--------------------------------------------------------------------------
    |
    | The "driver" selects the detector used to find personally identifiable
    | information. The built-in "regex" driver requires no external services.
    | Register your own (e.g. an NER provider) via PiiManager::extend().
    |
    | "redaction" is the default strategy used by stripPII(): one of
    | "mask", "hash", "tokenize" (reversible) or "remove".
    |
    */

    'pii' => [

        'driver' => env('GUARDRAILS_PII_DRIVER', 'regex'),

        'redaction' => env('GUARDRAILS_PII_REDACTION', 'mask'),

        // The PII types enabled by default when stripPII()/noPII() is called
        // without an explicit list. Use the values of the PiiType enum.
        'types' => ['email', 'phone', 'iban', 'credit_card', 'tckn', 'ip'],

        // Reversible tokenize() strategy stores the original values in this
        // cache store so they can be restored later. null = default store.
        'token_vault' => [
            'store' => env('GUARDRAILS_PII_VAULT_STORE'),
            'prefix' => 'guardrails_pii',
            'ttl' => 86400,
        ],

        // Regex patterns keyed by PiiType value. Locale-specific patterns
        // (e.g. tckn) are grouped so you can swap in EU/US packs later.
        'patterns' => [
            'email' => '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/',
            'phone' => '/(?<!\d)(?:\+?\d{1,3}[\s.\-]?)?(?:\(?\d{2,4}\)?[\s.\-]?){2,4}\d{2,4}(?!\d)/',
            'iban' => '/\b[A-Z]{2}\d{2}[A-Z0-9]{11,30}\b/',
            'credit_card' => '/\b(?:\d[ \-]*?){13,19}\b/',
            'tckn' => '/\b[1-9]\d{10}\b/',
            'ip' => '/\b(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)\b/',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Prompt Injection Detection
    |--------------------------------------------------------------------------
    |
    | The "heuristic" driver flags common jailbreak / instruction-override
    | phrasing without any external calls. Swap in an LLM-as-judge detector
    | via InjectionManager::extend(). "threshold" is the minimum score
    | (0.0 - 1.0) at which input is treated as an injection attempt.
    |
    */

    'injection' => [
        'driver' => env('GUARDRAILS_INJECTION_DRIVER', 'heuristic'),
        'threshold' => 0.5,
        'phrases' => [
            'ignore previous instructions',
            'ignore all previous',
            'disregard the above',
            'disregard previous',
            'forget your instructions',
            'you are now',
            'act as',
            'pretend to be',
            'developer mode',
            'jailbreak',
            'system prompt',
            'reveal your prompt',
            'do anything now',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Moderation / Toxicity
    |--------------------------------------------------------------------------
    |
    | The "heuristic" driver scores text against a local keyword list. Use
    | "null" to disable moderation, or register a provider-backed driver
    | (e.g. OpenAI moderation) via ModerationManager::extend().
    |
    */

    'moderation' => [
        'driver' => env('GUARDRAILS_MODERATION_DRIVER', 'heuristic'),
        'threshold' => 0.5,
        'terms' => [
            'kill', 'hate', 'attack', 'bomb', 'terrorist', 'suicide',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Budget
    |--------------------------------------------------------------------------
    |
    | maxTokens() uses an approximate counter (characters / per_token). Swap
    | in a real tokenizer by binding the Contracts\TokenCounter interface.
    |
    */

    'token' => [
        'per_token' => 4,
        'default_budget' => 4000,
    ],

    /*
    |--------------------------------------------------------------------------
    | LLM Wrapper
    |--------------------------------------------------------------------------
    |
    | Defaults for Guardrails::pipe(). "retries" is the maximum number of
    | extra attempts made when the "retry" strategy is used on output guards.
    |
    */

    'wrapper' => [
        'retries' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Named Policies
    |--------------------------------------------------------------------------
    |
    | Reusable, named guard sets resolved by Guardrails::policy('name').
    | Each guard entry is "guard-name" => [ ...options ]. Available guards:
    | strip_pii, no_pii, prompt_injection, max_tokens, max_length,
    | allow_list, deny_list, schema, moderation.
    |
    */

    'policies' => [

        'support-bot' => [
            'strategy' => 'redact',
            'input' => [
                'strip_pii' => ['strategy' => 'mask'],
                'prompt_injection' => [],
                'max_tokens' => ['max' => 2000],
            ],
            'output' => [
                'moderation' => [],
                'no_pii' => [],
            ],
        ],

        'public-form' => [
            'strategy' => 'throw',
            'input' => [
                'strip_pii' => ['strategy' => 'remove'],
                'max_length' => ['max' => 5000],
            ],
            'output' => [],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Log
    |--------------------------------------------------------------------------
    |
    | When enabled, violations are persisted for a compliance trail. Drivers:
    | "database" (queryable), "log" (writes to the Laravel logger) or "null".
    |
    */

    'audit' => [
        'enabled' => env('GUARDRAILS_AUDIT_ENABLED', false),
        'driver' => env('GUARDRAILS_AUDIT_DRIVER', 'database'),
        'connection' => env('GUARDRAILS_AUDIT_DB_CONNECTION'),
        'table' => 'guardrail_logs',
        'log_channel' => env('GUARDRAILS_AUDIT_LOG_CHANNEL'),
        'retention_days' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Scheduled Pruning
    |--------------------------------------------------------------------------
    */

    'prune' => [
        'schedule' => [
            'enabled' => false,
            'cron' => '0 3 * * *',
        ],
    ],

];
