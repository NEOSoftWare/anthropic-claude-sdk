<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types;

use Anthropic\ClaudeAgent\Types\Messages\SDKAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultSuccess;
use Anthropic\ClaudeAgent\Types\Messages\SDKSystemMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKUserMessage;
use Anthropic\ClaudeAgent\Types\Messages\GenericMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKAPIRetryMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKPartialAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKStatusMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultError;

/**
 * Обёртка над PHP Generator, который последовательно отдаёт SDKMessage-объекты
 * по мере поступления данных из claude-процесса.
 *
 * Использование:
 *   foreach ($query->messages() as $msg) { ... }
 *
 * Или блокирующий сбор результата:
 *   $result = $query->collect();
 */
class Query
{
    /** @var \Generator<int, SDKAssistantMessage|SDKUserMessage|SDKResultSuccess|SDKResultError|SDKSystemMessage|SDKPartialAssistantMessage|SDKStatusMessage|SDKAPIRetryMessage|GenericMessage, mixed, void> */
    private \Generator $generator;

    /**
     * @param \Generator<int, object, mixed, void> $generator
     */
    public function __construct(\Generator $generator)
    {
        $this->generator = $generator;
    }

    /**
     * Возвращает генератор SDKMessage-объектов.
     *
     * @return \Generator<int, SDKAssistantMessage|SDKUserMessage|SDKResultSuccess|SDKResultError|SDKSystemMessage|SDKPartialAssistantMessage|SDKStatusMessage|SDKAPIRetryMessage|GenericMessage, mixed, void>
     */
    public function messages(): \Generator
    {
        return $this->generator;
    }

    /**
     * Блокирует выполнение до получения финального ответа от ассистента.
     * Собирает все сообщения и возвращает итоговый QueryResult.
     *
     * @throws \Anthropic\ClaudeAgent\Exceptions\ResultErrorException  если результат — ошибка
     */
    public function collect(): QueryResult
    {
        $finalResult  = null;
        $sessionId    = '';

        foreach ($this->generator as $msg) {
            if ($msg instanceof SDKResultSuccess) {
                $finalResult = $msg;
                $sessionId   = $msg->sessionId;
            } elseif ($msg instanceof SDKResultError) {
                throw new \Anthropic\ClaudeAgent\Exceptions\ResultErrorException($msg);
            } elseif (isset($msg->sessionId)) {
                $sessionId = $msg->sessionId;
            }
        }

        return new QueryResult(
            result: $finalResult?->result ?? '',
            sessionId: $sessionId,
            resultMessage: $finalResult,
        );
    }
}
