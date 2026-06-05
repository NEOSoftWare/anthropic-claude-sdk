<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Системное инициализационное сообщение (первое сообщение в потоке).
 * Содержит информацию о сессии: модель, инструменты, режим разрешений.
 *
 * Соответствует SDKSystemMessage (subtype: 'init') из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKSystemMessage
{
    public string $type;
    public string $subtype;

    /**
     * @param string[]                         $tools
     * @param array<array{name:string,status:string}> $mcpServers
     * @param string[]                         $slashCommands
     * @param string[]                         $skills
     * @param array<array{name:string,path:string}> $plugins
     * @param string[]|null                    $agents
     * @param string[]|null                    $betas
     */
    public function __construct(
        public string $claudeCodeVersion,
        public string $cwd,
        public string $model,
        public string $permissionMode,
        public string $apiKeySource,
        public array $tools,
        public array $mcpServers,
        public array $slashCommands,
        public string $outputStyle,
        public array $skills,
        public array $plugins,
        public string|null $fastModeState,
        public array|null $agents,
        public array|null $betas,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type    = 'system';
        $this->subtype = 'init';
    }
}
