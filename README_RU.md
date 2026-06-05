# Anthropic Claude Agent SDK for PHP

PHP 8.2 SDK для работы с [Claude Agent (Claude Code)](https://claude.ai/download).  
Порт пакета [`@anthropic-ai/claude-agent-sdk`](https://www.npmjs.com/package/@anthropic-ai/claude-agent-sdk) (TypeScript).

## Требования

- PHP **8.2+**
- Composer

## Установка

```bash
composer require neosoftware/anthropic-claude-sdk
```

### Бинарник Claude

SDK запускает `claude` (Claude Code CLI) как подпроцесс. Укажите путь к нему одним из способов:

**Через `QueryOptions`** — явно для конкретного агента:
```php
new QueryOptions(claudePathOverride: '/usr/local/bin/claude')
```

**Через переменную окружения** — глобально для всего приложения:
```bash
CLAUDE_PATH=/usr/local/bin/claude php artisan ...
```

**Установка в `vendor/bin`** — удобно для контейнеров и серверов, где Claude Code не установлен глобально.
Команда скачивает бинарник для вашей платформы из npm и добавляет симлинк `vendor/bin/claude`:

```bash
vendor/bin/install-claude
```

Разрешения `allow-plugins` не требуются.

## Быстрый старт

```php
<?php
require 'vendor/autoload.php';

use Anthropic\ClaudeAgent\ClaudeAgent;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;

$agent = new ClaudeAgent(new QueryOptions(
    apiKey: $_ENV['ANTHROPIC_API_KEY'],
));

$result = $agent->run('Объясни что делает функция array_chunk в PHP.');

echo $result->result;
```

---

## Инициализация

### `new ClaudeAgent(QueryOptions $options = new QueryOptions())`

Создаёт главный объект SDK. При первом вызове `query()` / `run()` автоматически находит и запускает `claude` CLI.

```php
$agent = new ClaudeAgent(new QueryOptions(
    apiKey:             'sk-ant-...',           // API-ключ Anthropic (или ANTHROPIC_API_KEY env)
    model:              'claude-sonnet-4-6',     // модель (опционально)
    claudePathOverride: '/usr/local/bin/claude', // свой путь к claude (опционально)
));
```

---

## QueryOptions

| Свойство | Тип | По умолчанию | Описание |
|---|---|---|---|
| `apiKey` | `?string` | `null` | Ключ Anthropic API (передаётся как `ANTHROPIC_API_KEY`) |
| `model` | `?string` | `null` | Модель Claude (`claude-sonnet-4-6`, `claude-opus-4-7`, …) |
| `cwd` | `?string` | `null` | Рабочая директория процесса |
| `allowedTools` | `?string[]` | `null` | Инструменты, разрешённые без подтверждения |
| `disallowedTools` | `?string[]` | `null` | Запрещённые инструменты |
| `tools` | `?string[]` | `null` | Явный список доступных инструментов |
| `permissionMode` | `?string` | `null` | `'default'` \| `'acceptEdits'` \| `'bypassPermissions'` \| `'plan'` \| `'dontAsk'` |
| `maxTurns` | `?int` | `null` | Максимальное число ходов |
| `maxBudgetUsd` | `?float` | `null` | Максимальный бюджет в USD |
| `resume` | `?string` | `null` | Session ID для возобновления предыдущего разговора |
| `continue` | `bool` | `false` | Продолжить последний разговор в `cwd` |
| `sessionId` | `?string` | `null` | Использовать конкретный UUID сессии |
| `additionalDirectories` | `?string[]` | `null` | Дополнительные директории (`--add-dir`) |
| `mcpServers` | `?array` | `null` | MCP-серверы: имя → конфигурация |
| `persistSession` | `bool` | `true` | Сохранять сессию на диск |
| `maxThinkingTokens` | `?int` | `null` | Лимит токенов для мышления (устарело, используй `thinking`) |
| `effort` | `?string` | `null` | `'low'` \| `'medium'` \| `'high'` \| `'xhigh'` \| `'max'` |
| `thinking` | `?array` | `null` | `{type: 'adaptive'}` / `{type: 'enabled', budgetTokens: N}` / `{type: 'disabled'}` |
| `fallbackModel` | `?string` | `null` | Запасная модель |
| `betas` | `?string[]` | `null` | Бета-функции (например `'context-1m-2025-08-07'`) |
| `agent` | `?string` | `null` | Имя агента для главного треда |
| `allowDangerouslySkipPermissions` | `bool` | `false` | Обход всех проверок разрешений |
| `permissionPromptToolName` | `?string` | `null` | MCP-инструмент для запросов разрешений |
| `forkSession` | `bool` | `false` | Форк сессии при возобновлении |
| `resumeSessionAt` | `?string` | `null` | UUID сообщения, до которого возобновлять |
| `includeHookEvents` | `bool` | `false` | Включать хук-события в поток |
| `includePartialMessages` | `bool` | `false` | Включать частичные (стриминговые) сообщения |
| `verbose` | `bool` | `false` | Подробный вывод |
| `outputFormat` | `?array` | `null` | Конфигурация структурированного вывода |
| `settings` | `string\|array\|null` | `null` | Настройки (путь к JSON или объект) |
| `taskBudget` | `?array` | `null` | Бюджет задачи в токенах `['total' => N]` |
| `plugins` | `?array` | `null` | Плагины: `[['type' => 'local', 'path' => '...']]` |
| `extraArgs` | `?array` | `null` | Произвольные дополнительные CLI-аргументы |
| `env` | `?array` | `null` | Переменные окружения. Если задан — подпроцесс получит **только** их |
| `claudePathOverride` | `?string` | `null` | Абсолютный путь к своему бинарнику `claude` |
| `clientApp` | `?string` | `null` | Идентификатор приложения (→ `CLAUDE_AGENT_SDK_CLIENT_APP`) |
| `timeoutSeconds` | `?int` | `null` | Таймаут ожидания ответа в секундах |

---

## Запуск запросов

### `query()` — стриминг

Возвращает `Query` немедленно. Сообщения читаются по мере поступления через генератор.

```php
$query = $agent->query('Проверь все тесты и исправь ошибки');

foreach ($query->messages() as $msg) {
    match (true) {
        $msg instanceof SDKSystemMessage  => printf("[init] Модель: %s\n", $msg->model),
        $msg instanceof SDKAssistantMessage => printf("%s\n", $msg->getText()),
        $msg instanceof SDKResultSuccess  => printf("Токенов: %d\n", $msg->usage->outputTokens),
        default => null,
    };
}
```

### `query()->collect()` — блокирующий сбор

```php
$result = $agent->query('Задача')->collect();
echo $result->result;
```

### `run()` — сокращённый блокирующий вызов

```php
$result = $agent->run('Объясни этот код');
echo $result->result;
```

---

## Query

```php
$query = $agent->query('prompt');

// Стриминг через генератор
foreach ($query->messages() as $msg) { ... }

// Блокирующий сбор финального ответа (выбрасывает ResultErrorException при ошибке)
$result = $query->collect(); // QueryResult
```

### `QueryResult`

| Свойство | Тип | Описание |
|---|---|---|
| `result` | `string` | Финальный текстовый ответ ассистента |
| `sessionId` | `string` | UUID сессии |
| `resultMessage` | `?SDKResultSuccess` | Полный объект с токенами и стоимостью |

---

## Типы сообщений (SDKMessage)

Генератор `Query::messages()` отдаёт объекты следующих классов:

### `SDKSystemMessage` (type: 'system', subtype: 'init')

Первое сообщение в потоке. Содержит информацию о сессии.

```php
$msg->sessionId;         // string — UUID сессии
$msg->model;             // string — активная модель
$msg->permissionMode;    // string — режим разрешений
$msg->claudeCodeVersion; // string — версия Claude Code
$msg->tools;             // string[] — доступные инструменты
$msg->cwd;               // string — рабочая директория
```

### `SDKAssistantMessage` (type: 'assistant')

Полный ответ ассистента.

```php
$msg->getText();          // string — текстовый контент (удобный метод)
$msg->message;            // array  — полный объект BetaMessage
$msg->error;              // ?string — ошибка API (если есть)
$msg->uuid;               // string
$msg->sessionId;          // string
```

### `SDKUserMessage` (type: 'user')

Сообщение пользователя (включая replay из истории).

```php
$msg->message;    // array
$msg->isReplay;   // bool
$msg->isSynthetic; // bool
```

### `SDKResultSuccess` (type: 'result', subtype: 'success')

Финальное сообщение об успешном завершении.

```php
$msg->result;         // string — финальный текст ответа
$msg->usage;          // Usage — токены
$msg->totalCostUsd;   // float — стоимость в USD
$msg->numTurns;       // int — количество ходов
$msg->durationMs;     // int — время выполнения
$msg->sessionId;      // string
$msg->structuredOutput; // mixed — если использовался outputFormat
```

### `SDKResultError` (type: 'result', subtype: 'error_*')

Финальное сообщение об ошибке.

```php
$msg->subtype;  // 'error_during_execution'|'error_max_turns'|'error_max_budget_usd'|...
$msg->errors;   // string[]
$msg->usage;    // Usage
```

### `SDKAPIRetryMessage` (type: 'system', subtype: 'api_retry')

Уведомление о повторной попытке запроса к API.

```php
$msg->attempt;      // int
$msg->maxRetries;   // int
$msg->retryDelayMs; // int
$msg->errorStatus;  // ?int — HTTP-код ошибки
```

### `SDKPartialAssistantMessage` (type: 'partial_assistant')

Частичный (стриминговый) ответ. Только при `includePartialMessages: true`.

### `GenericMessage`

Заглушка для неизвестных типов. Содержит сырые данные в `$msg->data`.

---

## Usage

```php
$msg->usage->inputTokens;               // int
$msg->usage->outputTokens;              // int
$msg->usage->cacheCreationInputTokens;  // int
$msg->usage->cacheReadInputTokens;      // int
```

---

## Структурированный вывод

```php
$result = $agent->run(
    'Верни данные о проекте',
    new QueryOptions(
        outputFormat: [
            'type'   => 'json_schema',
            'schema' => [
                'type'                 => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'name'    => ['type' => 'string'],
                    'version' => ['type' => 'string'],
                ],
                'required' => ['name', 'version'],
            ],
        ],
    ),
);

// При json_schema данные в structuredOutput, поле result остаётся пустым
$data = $result->resultMessage?->structuredOutput;
echo $data['name'];
```

---

## Возобновление сессии

```php
// Первый запрос — запомнить sessionId
$result = $agent->run('Первое сообщение.');
$sessionId = $result->sessionId;

// Возобновить сессию позже
$result2 = $agent->run('Что ты говорил в прошлый раз?', new QueryOptions(
    resume: $sessionId,
));
echo $result2->result;

// Или продолжить последний разговор в текущей директории
$result3 = $agent->run('Продолжи.', new QueryOptions(
    continue: true,
));
```

---

## MCP-серверы

```php
$result = $agent->run('Список файлов', new QueryOptions(
    mcpServers: [
        'my-server' => [
            'command' => 'node',
            'args'    => ['./my-mcp-server.js'],
        ],
    ],
));
```

---

## Обработка ошибок

```php
use Anthropic\ClaudeAgent\Exceptions\ClaudeException;
use Anthropic\ClaudeAgent\Exceptions\ParseException;
use Anthropic\ClaudeAgent\Exceptions\ResultErrorException;
use Anthropic\ClaudeAgent\Exceptions\SpawnException;

try {
    $result = $agent->run('...');
} catch (ResultErrorException $e) {
    // Claude вернул ошибочный result (max_turns, max_budget и т.п.)
    echo "Ошибка: {$e->result->subtype}\n";
    print_r($e->result->errors);
} catch (SpawnException $e) {
    // claude CLI не найден, не запустился или завис
    echo "Ошибка запуска: " . $e->getMessage();
} catch (ParseException $e) {
    // claude вернул невалидный JSON в JSONL-потоке
    echo "Ошибка парсинга: " . $e->getMessage();
} catch (ClaudeException $e) {
    // Базовый класс всех исключений SDK
    echo "Ошибка SDK: " . $e->getMessage();
}
```

| Исключение | Когда |
|---|---|
| `ResultErrorException` | Claude вернул `type=result, is_error=true` |
| `SpawnException` | claude не найден, не запустился, завис или завершился с ненулевым кодом |
| `ParseException` | claude вернул невалидный JSON в JSONL-потоке |
| `ClaudeException` | Базовый класс всех исключений SDK |

---

## Полный пример

```php
<?php
require 'vendor/autoload.php';

use Anthropic\ClaudeAgent\ClaudeAgent;
use Anthropic\ClaudeAgent\Exceptions\ResultErrorException;
use Anthropic\ClaudeAgent\Exceptions\SpawnException;
use Anthropic\ClaudeAgent\Types\Messages\SDKAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultSuccess;
use Anthropic\ClaudeAgent\Types\Messages\SDKSystemMessage;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;

$agent = new ClaudeAgent(new QueryOptions(
    apiKey:        $_ENV['ANTHROPIC_API_KEY'],
    model:         'claude-sonnet-4-6',
    maxTurns:      10,
    permissionMode: 'acceptEdits',
    cwd:           '/path/to/project',
    effort:        'high',
));

try {
    // Стриминг
    $query = $agent->query('Найди и исправь баги в src/Payment.php');

    foreach ($query->messages() as $msg) {
        match (true) {
            $msg instanceof SDKSystemMessage    => printf("Сессия: %s\n", $msg->sessionId),
            $msg instanceof SDKAssistantMessage => print($msg->getText() . "\n"),
            $msg instanceof SDKResultSuccess    => printf(
                "Готово за %dms | $%.4f\n",
                $msg->durationMs,
                $msg->totalCostUsd,
            ),
            default => null,
        };
    }

    // Продолжить разговор
    $result = $agent->run('Теперь напиши тест для исправленного кода.');
    echo $result->result;

} catch (ResultErrorException $e) {
    echo "Ошибка: " . $e->getMessage() . PHP_EOL;
} catch (SpawnException $e) {
    echo "Ошибка запуска: " . $e->getMessage() . PHP_EOL;
}
```

---

## Лицензия

MIT
