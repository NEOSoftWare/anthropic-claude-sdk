<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

use Anthropic\ClaudeAgent\Types\ModelUsage;
use Anthropic\ClaudeAgent\Types\Usage;

/**
 * Финальное сообщение о успешном завершении запроса.
 *
 * Соответствует SDKResultSuccess из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKResultSuccess
{
    public string $type;
    public string $subtype;

    /**
     * @param array<string, ModelUsage> $modelUsage  Токены по моделям
     * @param array<mixed>              $permissionDenials
     */
    public function __construct(
        public int $durationMs,
        public int $durationApiMs,
        public bool $isError,
        public int $numTurns,
        public string $result,
        public string|null $stopReason,
        public float $totalCostUsd,
        public Usage $usage,
        public array $modelUsage,
        public array $permissionDenials,
        public mixed $structuredOutput,
        public string|null $terminalReason,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type    = 'result';
        $this->subtype = 'success';
    }
}
