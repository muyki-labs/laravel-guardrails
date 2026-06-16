<?php

namespace MuykiLabs\Guardrails\Moderation;

use MuykiLabs\Guardrails\Contracts\Moderator;

class NullModerator implements Moderator
{
    public function moderate(string $text): ModerationResult
    {
        return ModerationResult::safe();
    }
}
