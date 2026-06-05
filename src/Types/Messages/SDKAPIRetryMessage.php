<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Сообщение об ошибке API с предстоящим повтором запроса.
 *
 * Соответствует SDKAPIRetryMessage из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKAPIRetryMessage
{
    public string $type;
    public string $subtype;

    public function __construct(
        public int $attempt,
        public int $maxRetries,
        public int $retryDelayMs,
        public int|null $errorStatus,
        public string $error,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type    = 'system';
        $this->subtype = 'api_retry';
    }
}
