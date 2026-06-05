<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types;

/**
 * Статистика токенов по конкретной модели.
 */
readonly class ModelUsage
{
    public function __construct(
        public int $inputTokens,
        public int $outputTokens,
        public int $cacheCreationInputTokens,
        public int $cacheReadInputTokens,
        public float $costUsd,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            inputTokens: (int) ($data['input_tokens'] ?? 0),
            outputTokens: (int) ($data['output_tokens'] ?? 0),
            cacheCreationInputTokens: (int) ($data['cache_creation_input_tokens'] ?? 0),
            cacheReadInputTokens: (int) ($data['cache_read_input_tokens'] ?? 0),
            costUsd: (float) ($data['cost_usd'] ?? 0.0),
        );
    }
}
