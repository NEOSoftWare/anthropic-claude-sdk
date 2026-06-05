<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Частичное (стриминговое) сообщение ассистента.
 * Эмитируется только при includePartialMessages: true.
 *
 * Соответствует SDKPartialAssistantMessage из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKPartialAssistantMessage
{
    public string $type;

    /**
     * @param array<string, mixed> $message  Частичный объект BetaRawMessageStreamEvent
     */
    public function __construct(
        public array $message,
        public string|null $parentToolUseId,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type = 'partial_assistant';
    }
}
