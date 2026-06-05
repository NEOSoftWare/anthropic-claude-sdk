<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Types\Messages;

/**
 * Заглушка для неизвестных типов сообщений.
 * Позволяет коду работать даже при появлении новых типов в протоколе.
 */
readonly class GenericMessage
{
    public function __construct(
        public string $type,
        /** @var array<string, mixed> */
        public array $data,
    ) {
    }
}
