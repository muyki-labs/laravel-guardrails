<?php

namespace MuykiLabs\Guardrails\Enums;

enum PiiType: string
{
    case Email = 'email';
    case Phone = 'phone';
    case Iban = 'iban';
    case CreditCard = 'credit_card';
    case Tckn = 'tckn';
    case Ip = 'ip';

    /**
     * A short, human-readable label used in redaction placeholders.
     */
    public function label(): string
    {
        return match ($this) {
            self::Email => 'EMAIL',
            self::Phone => 'PHONE',
            self::Iban => 'IBAN',
            self::CreditCard => 'CARD',
            self::Tckn => 'TCKN',
            self::Ip => 'IP',
        };
    }
}
