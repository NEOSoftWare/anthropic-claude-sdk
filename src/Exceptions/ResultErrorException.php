<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Exceptions;

use Anthropic\ClaudeAgent\Types\Messages\SDKResultError;

class ResultErrorException extends ClaudeException
{
    public function __construct(
        public readonly SDKResultError $result,
    ) {
        parent::__construct("Claude returned an error result: {$result->subtype}");
    }
}
