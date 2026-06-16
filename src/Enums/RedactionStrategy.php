<?php

namespace MuykiLabs\Guardrails\Enums;

enum RedactionStrategy: string
{
    case Mask = 'mask';
    case Hash = 'hash';
    case Tokenize = 'tokenize';
    case Remove = 'remove';

    public static function fromName(string $strategy): self
    {
        return self::tryFrom(strtolower($strategy)) ?? self::Mask;
    }
}
