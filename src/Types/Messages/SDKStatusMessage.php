<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Статусное сообщение (отображается в UI как индикатор активности).
 */
readonly class SDKStatusMessage
{
    public string $type;

    public function __construct(
        public string $status,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type = 'status';
    }
}
