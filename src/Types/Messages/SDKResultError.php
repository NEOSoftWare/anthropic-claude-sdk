<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

use Anthropic\ClaudeAgent\Types\ModelUsage;
use Anthropic\ClaudeAgent\Types\Usage;

/**
 * Финальное сообщение об ошибке (превышен лимит ходов, бюджет и т.п.).
 *
 * Соответствует SDKResultError из @anthropic-ai/claude-agent-sdk.
 */
readonly class SDKResultError
{
    public string $type;

    /**
     * @param 'error_during_execution'|'error_max_turns'|'error_max_budget_usd'|'error_max_structured_output_retries' $subtype
     * @param array<string, ModelUsage> $modelUsage
     * @param array<mixed>              $permissionDenials
     * @param string[]                  $errors
     */
    public function __construct(
        public string $subtype,
        public int $durationMs,
        public int $durationApiMs,
        public bool $isError,
        public int $numTurns,
        public string|null $stopReason,
        public float $totalCostUsd,
        public Usage $usage,
        public array $modelUsage,
        public array $permissionDenials,
        public array $errors,
        public string|null $terminalReason,
        public string $uuid,
        public string $sessionId,
    ) {
        $this->type = 'result';
    }
}
