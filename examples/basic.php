<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Anthropic\ClaudeAgent\ClaudeAgent;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;

/**
 * Минимальный пример: простой блокирующий запрос к Claude.
 */
$agent = new ClaudeAgent(new QueryOptions(
    apiKey: $_ENV['ANTHROPIC_API_KEY'] ?? getenv('ANTHROPIC_API_KEY') ?: null,
));

$result = $agent->run('Объясни что делает функция array_chunk в PHP. Ответь коротко.');

echo $result->result . PHP_EOL;
echo 'Сессия: ' . $result->sessionId . PHP_EOL;

if ($result->resultMessage !== null) {
    printf(
        "Токенов: %d input / %d output | Стоимость: $%.6f | Ходов: %d\n",
        $result->resultMessage->usage->inputTokens,
        $result->resultMessage->usage->outputTokens,
        $result->resultMessage->totalCostUsd,
        $result->resultMessage->numTurns,
    );
}
