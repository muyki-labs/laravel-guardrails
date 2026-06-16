# Changelog

All notable changes to `laravel-guardrails` will be documented in this file.

## v0.1.0 - Unreleased

### Added

- Initial release.
- Fluent, composable guard pipeline via `Guardrails::for($value)`.
- Input guards: PII redaction (`stripPII`), prompt-injection detection
  (`blockPromptInjection`), token budget (`maxTokens`), length (`maxLength`),
  and allow/deny lists (`allow` / `deny`).
- Output guards: schema validation (`validateSchema`), moderation/toxicity
  (`blockToxic`), and PII leak detection (`noPII`).
- Provider-agnostic LLM wrapper (`Guardrails::pipe()`) running input guards
  before a call and output guards after, with a `retry` strategy.
- Pluggable, `extend()`-able detector managers: PII, moderation, and prompt
  injection, each shipping a zero-dependency built-in driver.
- Built-in regex PII detector (email, phone, IBAN, Luhn-checked credit card,
  TR TCKN, IP) with mask / hash / tokenize / remove redaction strategies.
- Config-driven named policies (e.g. `support-bot`, `public-form`).
- Violation strategies: `throw`, `redact`, `retry`, `null`.
- Lifecycle events: `GuardrailPassed`, `GuardrailViolated`, `InputRedacted`,
  `OutputBlocked`, `GuardrailRetried`.
- Opt-in audit log with database, log, and null stores.
- Artisan commands: `guardrails:check`, `guardrails:prune`, `guardrails:policies`.
