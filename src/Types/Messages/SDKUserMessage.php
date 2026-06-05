<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Сообщение пользователя (включая replay из истории сессии).
 *
 * Соответствует SDKUserMessage / SDKUserMessageReplay из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKUserMessage
{
    public string $type;

    /**
     * @param array<string, mixed> $message  Объект MessageParam из Anthropic API
     */
    public function __construct(
        public array $message,
        public string|null $parentToolUseId,
        public bool $isSynthetic,
        public bool $isReplay,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type = 'user';
    }
}
