<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Сообщение от ассистента (Claude). Содержит полный ответ модели.
 *
 * Соответствует SDKAssistantMessage из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKAssistantMessage
{
    public string $type;

    /**
     * @param array<string, mixed> $message  Сырой объект BetaMessage из Anthropic API
     * @param string|null          $error     Тип ошибки, если запрос к API завершился неудачей
     */
    public function __construct(
        public array $message,
        public string|null $parentToolUseId,
        public string|null $error,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type = 'assistant';
    }

    /**
     * Возвращает текстовый контент последнего текстового блока ответа ассистента.
     * Удобный метод для получения текста без парсинга message вручную.
     */
    public function getText(): string
    {
        $content = $this->message['content'] ?? [];
        if (is_string($content)) {
            return $content;
        }
        $text = '';
        foreach ((array) $content as $block) {
            if (is_array($block) && ($block['type'] ?? '') === 'text') {
                $text .= $block['text'] ?? '';
            }
        }
        return $text;
    }
}
