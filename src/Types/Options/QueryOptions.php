<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Options;

/**
 * Опции для метода ClaudeAgent::query().
 *
 * Соответствует интерфейсу Options из @anthropic-ai/claude-agent-sdk.
 *
 * Все свойства опциональны и имеют значения по умолчанию null/false.
 * Если значение null — соответствующий CLI-флаг не передаётся.
 */
readonly class QueryOptions
{
    /**
     * @param string|null   $apiKey                    Ключ Anthropic API (иначе из ANTHROPIC_API_KEY)
     * @param string|null   $model                     Модель Claude (например 'claude-sonnet-4-6')
     * @param string|null   $cwd                       Рабочая директория для claude-процесса
     * @param string[]|null $allowedTools              Инструменты, разрешённые без подтверждения
     * @param string[]|null $disallowedTools           Запрещённые инструменты
     * @param string[]|null $tools                     Список доступных инструментов
     * @param string|null   $permissionMode            Режим разрешений: 'default'|'acceptEdits'|'bypassPermissions'|'plan'|'dontAsk'
     * @param int|null      $maxTurns                  Максимальное число ходов
     * @param float|null    $maxBudgetUsd              Максимальный бюджет в USD
     * @param string|null   $resume                    ID сессии для возобновления
     * @param bool          $continue                  Продолжить последний разговор в cwd
     * @param string|null   $sessionId                 Использовать конкретный UUID сессии
     * @param string[]|null $additionalDirectories     Дополнительные директории (--add-dir)
     * @param array<string, mixed>|null $mcpServers    MCP-серверы (имя → конфигурация)
     * @param bool          $persistSession            Сохранять сессию на диск (по умолчанию true)
     * @param int|null      $maxThinkingTokens         Максимум токенов для мышления (устарело, см. $thinking)
     * @param string|null   $effort                    Уровень усилий: 'low'|'medium'|'high'|'xhigh'|'max'
     * @param array<string, mixed>|null $thinking      Конфигурация мышления {type: 'adaptive'|'enabled'|'disabled', ...}
     * @param string|null   $fallbackModel             Запасная модель при недоступности основной
     * @param string[]|null $betas                     Бета-функции
     * @param string|null   $agent                     Имя агента для главного треда
     * @param bool          $allowDangerouslySkipPermissions  Обход всех проверок разрешений
     * @param string|null   $permissionPromptToolName  MCP-инструмент для запросов разрешений
     * @param bool          $forkSession               Форк сессии при возобновлении
     * @param string|null   $resumeSessionAt           UUID сообщения, до которого возобновлять
     * @param bool          $includeHookEvents         Включать хук-события в поток
     * @param bool          $includePartialMessages    Включать частичные сообщения
     * @param bool          $verbose                   Подробный вывод
     * @param array<string, mixed>|null $outputFormat  Конфигурация структурированного вывода
     * @param string|array<string, mixed>|null $settings  Настройки (путь к JSON-файлу или объект)
     * @param array<string, int>|null $taskBudget      Бюджет задачи в токенах {total: N}
     * @param array<array{type: string, path?: string}>|null $plugins  Плагины
     * @param array<string, string|null>|null $extraArgs  Дополнительные CLI-аргументы
     * @param array<string, string>|null $env           Переменные окружения для подпроцесса
     * @param string|null   $claudePathOverride        Абсолютный путь к своему бинарнику claude
     * @param string|null   $clientApp                 Идентификатор приложения для User-Agent
     * @param int|null      $timeoutSeconds            Таймаут ожидания ответа в секундах
     */
    public function __construct(
        public ?string $apiKey = null,
        public ?string $model = null,
        public ?string $cwd = null,
        public ?array $allowedTools = null,
        public ?array $disallowedTools = null,
        public ?array $tools = null,
        public ?string $permissionMode = null,
        public ?int $maxTurns = null,
        public ?float $maxBudgetUsd = null,
        public ?string $resume = null,
        public bool $continue = false,
        public ?string $sessionId = null,
        public ?array $additionalDirectories = null,
        public ?array $mcpServers = null,
        public bool $persistSession = true,
        public ?int $maxThinkingTokens = null,
        public ?string $effort = null,
        public ?array $thinking = null,
        public ?string $fallbackModel = null,
        public ?array $betas = null,
        public ?string $agent = null,
        public bool $allowDangerouslySkipPermissions = false,
        public ?string $permissionPromptToolName = null,
        public bool $forkSession = false,
        public ?string $resumeSessionAt = null,
        public bool $includeHookEvents = false,
        public bool $includePartialMessages = false,
        public bool $verbose = false,
        public ?array $outputFormat = null,
        public string|array|null $settings = null,
        public ?array $taskBudget = null,
        public ?array $plugins = null,
        public ?array $extraArgs = null,
        public ?array $env = null,
        public ?string $claudePathOverride = null,
        public ?string $clientApp = null,
        public ?int $timeoutSeconds = null,
    ) {
    }
}
