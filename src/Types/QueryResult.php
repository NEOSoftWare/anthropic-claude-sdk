<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types;

use Anthropic\ClaudeAgent\Types\Messages\SDKResultSuccess;

/**
 * Собранный результат вызова query() в блокирующем режиме.
 *
 * Аналог Turn в openai_sdk, но для claude-agent-sdk.
 * Содержит финальный ответ и статистику из SDKResultSuccess.
 */
readonly class QueryResult
{
    public function __construct(
        /** Финальный текстовый ответ ассистента */
        public string $result,
        /** UUID сессии */
        public string $sessionId,
        /** Статистика выполнения */
        public SDKResultSuccess|null $resultMessage,
    ) {
    }
}
