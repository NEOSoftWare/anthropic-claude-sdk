<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent;

use Anthropic\ClaudeAgent\Internal\ClaudeExec;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;
use Anthropic\ClaudeAgent\Types\Query;

/**
 * Главный класс PHP-порта @anthropic-ai/claude-agent-sdk.
 *
 * Запускает Claude Code CLI как подпроцесс и предоставляет доступ к потоку
 * SDKMessage-событий через генератор PHP.
 *
 * Пример:
 *   $agent = new ClaudeAgent(new QueryOptions(apiKey: 'sk-ant-...'));
 *   $query = $agent->query('Объясни что делает array_chunk в PHP.');
 *   $result = $query->collect();
 *   echo $result->result;
 *
 * Или со стримингом:
 *   foreach ($agent->query('Задача')->messages() as $msg) {
 *       if ($msg instanceof SDKAssistantMessage) {
 *           echo $msg->getText();
 *       }
 *   }
 */
class ClaudeAgent
{
    private ClaudeExec $exec;

    public function __construct(private readonly QueryOptions $options = new QueryOptions())
    {
        $this->exec = new ClaudeExec($options);
    }

    /**
     * Запускает Claude с заданным промптом.
     *
     * Возвращает {@see Query} — обёртку над генератором SDKMessage.
     * Процесс стартует лениво при первой итерации.
     *
     * @param string $prompt  Текст запроса к Claude
     * @param QueryOptions|null $options  Переопределяет настройки для этого конкретного запроса
     */
    public function query(string $prompt, ?QueryOptions $options = null): Query
    {
        $exec = $options !== null
            ? new ClaudeExec($this->merge($options))
            : $this->exec;

        return new Query($exec->run($prompt));
    }

    /**
     * Сливает переданные опции поверх базовых: ненулевые / нефалсовые значения из
     * $override замещают значения из $this->options, остальное берётся из базовых.
     */
    private function merge(QueryOptions $override): QueryOptions
    {
        $base = $this->options;

        return new QueryOptions(
            apiKey:                          $override->apiKey                          ?? $base->apiKey,
            model:                           $override->model                           ?? $base->model,
            cwd:                             $override->cwd                             ?? $base->cwd,
            allowedTools:                    $override->allowedTools                    ?? $base->allowedTools,
            disallowedTools:                 $override->disallowedTools                 ?? $base->disallowedTools,
            tools:                           $override->tools                           ?? $base->tools,
            permissionMode:                  $override->permissionMode                  ?? $base->permissionMode,
            maxTurns:                        $override->maxTurns                        ?? $base->maxTurns,
            maxBudgetUsd:                    $override->maxBudgetUsd                    ?? $base->maxBudgetUsd,
            resume:                          $override->resume                          ?? $base->resume,
            continue:                        $override->continue                        ?: $base->continue,
            sessionId:                       $override->sessionId                       ?? $base->sessionId,
            additionalDirectories:           $override->additionalDirectories           ?? $base->additionalDirectories,
            mcpServers:                      $override->mcpServers                      ?? $base->mcpServers,
            persistSession:                  $override->persistSession,
            maxThinkingTokens:               $override->maxThinkingTokens               ?? $base->maxThinkingTokens,
            effort:                          $override->effort                          ?? $base->effort,
            thinking:                        $override->thinking                        ?? $base->thinking,
            fallbackModel:                   $override->fallbackModel                   ?? $base->fallbackModel,
            betas:                           $override->betas                           ?? $base->betas,
            agent:                           $override->agent                           ?? $base->agent,
            allowDangerouslySkipPermissions: $override->allowDangerouslySkipPermissions ?: $base->allowDangerouslySkipPermissions,
            permissionPromptToolName:        $override->permissionPromptToolName        ?? $base->permissionPromptToolName,
            forkSession:                     $override->forkSession                     ?: $base->forkSession,
            resumeSessionAt:                 $override->resumeSessionAt                 ?? $base->resumeSessionAt,
            includeHookEvents:               $override->includeHookEvents               ?: $base->includeHookEvents,
            includePartialMessages:          $override->includePartialMessages          ?: $base->includePartialMessages,
            verbose:                         $override->verbose                         ?: $base->verbose,
            outputFormat:                    $override->outputFormat                    ?? $base->outputFormat,
            settings:                        $override->settings                        ?? $base->settings,
            taskBudget:                      $override->taskBudget                      ?? $base->taskBudget,
            plugins:                         $override->plugins                         ?? $base->plugins,
            extraArgs:                       $override->extraArgs                       ?? $base->extraArgs,
            env:                             $override->env                             ?? $base->env,
            claudePathOverride:              $override->claudePathOverride              ?? $base->claudePathOverride,
            clientApp:                       $override->clientApp                       ?? $base->clientApp,
            timeoutSeconds:                  $override->timeoutSeconds                  ?? $base->timeoutSeconds,
        );
    }

    /**
     * Удобный метод: запускает Claude и блокирует до получения финального ответа.
     *
     * @throws \Anthropic\ClaudeAgent\Exceptions\ResultErrorException  если Claude вернул ошибку
     * @throws \Anthropic\ClaudeAgent\Exceptions\SpawnException         если не удалось запустить claude
     */
    public function run(string $prompt, ?QueryOptions $options = null): \Anthropic\ClaudeAgent\Types\QueryResult
    {
        return $this->query($prompt, $options)->collect();
    }
}
