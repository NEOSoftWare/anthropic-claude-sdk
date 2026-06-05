<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use Anthropic\ClaudeAgent\ClaudeAgent;
use Anthropic\ClaudeAgent\Exceptions\ResultErrorException;
use Anthropic\ClaudeAgent\Exceptions\SpawnException;
use Anthropic\ClaudeAgent\Types\Messages\SDKAPIRetryMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultError;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultSuccess;
use Anthropic\ClaudeAgent\Types\Messages\SDKSystemMessage;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;

/**
 * Расширенный пример: стриминг событий, многооборотный диалог и обработка ошибок.
 */

$options = new QueryOptions(
    apiKey: $_ENV['ANTHROPIC_API_KEY'] ?? getenv('ANTHROPIC_API_KEY') ?: null,
    model: 'claude-sonnet-4-6',
    maxTurns: 5,
    permissionMode: 'acceptEdits',
    additionalDirectories: ['/tmp'],
    persistSession: true,   // сессия должна сохраняться, чтобы resume работал
    includePartialMessages: false,
    verbose: false,
    timeoutSeconds: 120,
);

$agent = new ClaudeAgent($options);

// ── Стриминг событий ──────────────────────────────────────────────────────────

echo "=== Стриминг ===".PHP_EOL;

$query = $agent->query('Напиши PHP-функцию сортировки пузырьком с комментариями.');
$sessionId = null;
foreach ($query->messages() as $msg) {
    match (true) {
        $msg instanceof SDKSystemMessage => printf(
            "[init] Сессия %s | Модель: %s | Режим: %s\n",
            $sessionId = $msg->sessionId,
            $msg->model,
            $msg->permissionMode,
        ),
        $msg instanceof SDKAssistantMessage => printf(
            "[assistant] %s\n",
            $msg->getText(),
        ),
        $msg instanceof SDKAPIRetryMessage => printf(
            "[retry] Попытка %d/%d, задержка %dms\n",
            $msg->attempt,
            $msg->maxRetries,
            $msg->retryDelayMs,
        ),
        $msg instanceof SDKResultSuccess => printf(
            "[result] Токенов: %d+%d | $%.6f | %dms\n",
            $msg->usage->inputTokens,
            $msg->usage->outputTokens,
            $msg->totalCostUsd,
            $msg->durationMs,
        ),
        $msg instanceof SDKResultError => printf(
            "[error] %s\n",
            $msg->subtype,
        ),
        default => null,
    };
}

// ── Возобновление сессии ──────────────────────────────────────────────────────

echo PHP_EOL."=== Возобновление ===".PHP_EOL;

$resumed = $agent->query('Что было в твоём последнем сообщении?', new QueryOptions(
    resume: $sessionId,
));
$result = $resumed->collect();
echo $result->result.PHP_EOL;

// ── Структурированный вывод ───────────────────────────────────────────────────

echo PHP_EOL."=== Структурированный вывод ===".PHP_EOL;

try {
    $result = $agent->run(
        'Верни данные о числе Фибоначчи для n=10',
        new QueryOptions(
            outputFormat: [
                'type' => 'json_schema',
                'schema' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'properties' => [
                        'n' => ['type' => 'integer'],
                        'value' => ['type' => 'integer'],
                    ],
                    'required' => ['n', 'value'],
                ],
            ],
        ),
    );

    // При outputFormat: json_schema данные находятся в structuredOutput, не в result
    $data = $result->resultMessage?->structuredOutput;
    printf("F(%d) = %d\n", $data['n'] ?? 0, $data['value'] ?? 0);
} catch (ResultErrorException $e) {
    echo "Ошибка агента: ".$e->getMessage().PHP_EOL;
} catch (SpawnException $e) {
    echo "Ошибка запуска: ".$e->getMessage().PHP_EOL;
}

echo PHP_EOL."=== Обычный запрос (проверка что outputFormat: null) ===".PHP_EOL;

$result = $agent->run('Какая ты модель?');

echo $result->result.PHP_EOL;

// ── Обработка ошибок ──────────────────────────────────────────────────────────

//echo PHP_EOL."=== Обработка ошибок ===".PHP_EOL;
//
//try {
//    $result = $agent->run('Задача', new QueryOptions(
//        apiKey: 'invalid-key',
//        maxTurns: 1,
//    ));
//    echo $result->result.PHP_EOL;
//} catch (ResultErrorException $e) {
//    echo "Ошибка агента ({$e->result->subtype}): ".$e->getMessage().PHP_EOL;
//} catch (SpawnException $e) {
//    echo "Ошибка запуска: ".$e->getMessage().PHP_EOL;
//} catch (\Anthropic\ClaudeAgent\Exceptions\ParseException $e) {
//    echo "Ошибка парсинга: ".$e->getMessage().PHP_EOL;
//}
