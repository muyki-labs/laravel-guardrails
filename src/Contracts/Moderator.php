<?php

namespace MuykiLabs\Guardrails\Contracts;

use MuykiLabs\Guardrails\Moderation\ModerationResult;

interface Moderator
{
    /**
     * Score the given text for unsafe / toxic content.
     */
    public function moderate(string $text): ModerationResult;
}
