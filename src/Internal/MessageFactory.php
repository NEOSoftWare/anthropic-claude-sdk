<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Internal;

use Anthropic\ClaudeAgent\Exceptions\ParseException;
use Anthropic\ClaudeAgent\Types\Messages\GenericMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKAPIRetryMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKPartialAssistantMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultError;
use Anthropic\ClaudeAgent\Types\Messages\SDKResultSuccess;
use Anthropic\ClaudeAgent\Types\Messages\SDKStatusMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKSystemMessage;
use Anthropic\ClaudeAgent\Types\Messages\SDKUserMessage;
use Anthropic\ClaudeAgent\Types\ModelUsage;
use Anthropic\ClaudeAgent\Types\Usage;

/** @internal */
final class MessageFactory
{
    public static function fromJson(string $line): object
    {
        $data = json_decode($line, true);
        if (! is_array($data)) {
            throw new ParseException("Не удалось распарсить сообщение: {$line}");
        }

        $type    = $data['type'] ?? '';
        $subtype = $data['subtype'] ?? '';

        return match (true) {
            $type === 'assistant'         => self::parseAssistant($data),
            $type === 'user'              => self::parseUser($data),
            $type === 'partial_assistant' => self::parsePartialAssistant($data),
            $type === 'result' && $subtype === 'success' => self::parseResultSuccess($data),
            $type === 'result'            => self::parseResultError($data),
            $type === 'system' && $subtype === 'init'    => self::parseSystemInit($data),
            $type === 'system' && $subtype === 'api_retry' => self::parseApiRetry($data),
            $type === 'status'            => self::parseStatus($data),
            default                       => new GenericMessage(type: $type, data: $data),
        };
    }

    private static function parseAssistant(array $data): SDKAssistantMessage
    {
        return new SDKAssistantMessage(
            message: (array) ($data['message'] ?? []),
            parentToolUseId: $data['parent_tool_use_id'] ?? null,
            error: $data['error'] ?? null,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseUser(array $data): SDKUserMessage
    {
        return new SDKUserMessage(
            message: (array) ($data['message'] ?? []),
            parentToolUseId: $data['parent_tool_use_id'] ?? null,
            isSynthetic: (bool) ($data['isSynthetic'] ?? false),
            isReplay: (bool) ($data['isReplay'] ?? false),
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parsePartialAssistant(array $data): SDKPartialAssistantMessage
    {
        return new SDKPartialAssistantMessage(
            message: (array) ($data['message'] ?? []),
            parentToolUseId: $data['parent_tool_use_id'] ?? null,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseResultSuccess(array $data): SDKResultSuccess
    {
        $modelUsage = [];
        foreach ((array) ($data['modelUsage'] ?? []) as $model => $mu) {
            $modelUsage[$model] = ModelUsage::fromArray((array) $mu);
        }

        return new SDKResultSuccess(
            durationMs: (int) ($data['duration_ms'] ?? 0),
            durationApiMs: (int) ($data['duration_api_ms'] ?? 0),
            isError: (bool) ($data['is_error'] ?? false),
            numTurns: (int) ($data['num_turns'] ?? 0),
            result: (string) ($data['result'] ?? ''),
            stopReason: $data['stop_reason'] ?? null,
            totalCostUsd: (float) ($data['total_cost_usd'] ?? 0.0),
            usage: Usage::fromArray((array) ($data['usage'] ?? [])),
            modelUsage: $modelUsage,
            permissionDenials: (array) ($data['permission_denials'] ?? []),
            structuredOutput: $data['structured_output'] ?? null,
            terminalReason: $data['terminal_reason'] ?? null,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseResultError(array $data): SDKResultError
    {
        $modelUsage = [];
        foreach ((array) ($data['modelUsage'] ?? []) as $model => $mu) {
            $modelUsage[$model] = ModelUsage::fromArray((array) $mu);
        }

        return new SDKResultError(
            subtype: (string) ($data['subtype'] ?? 'error_during_execution'),
            durationMs: (int) ($data['duration_ms'] ?? 0),
            durationApiMs: (int) ($data['duration_api_ms'] ?? 0),
            isError: (bool) ($data['is_error'] ?? true),
            numTurns: (int) ($data['num_turns'] ?? 0),
            stopReason: $data['stop_reason'] ?? null,
            totalCostUsd: (float) ($data['total_cost_usd'] ?? 0.0),
            usage: Usage::fromArray((array) ($data['usage'] ?? [])),
            modelUsage: $modelUsage,
            permissionDenials: (array) ($data['permission_denials'] ?? []),
            errors: (array) ($data['errors'] ?? []),
            terminalReason: $data['terminal_reason'] ?? null,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseSystemInit(array $data): SDKSystemMessage
    {
        return new SDKSystemMessage(
            claudeCodeVersion: (string) ($data['claude_code_version'] ?? ''),
            cwd: (string) ($data['cwd'] ?? ''),
            model: (string) ($data['model'] ?? ''),
            permissionMode: (string) ($data['permissionMode'] ?? 'default'),
            apiKeySource: (string) ($data['apiKeySource'] ?? ''),
            tools: (array) ($data['tools'] ?? []),
            mcpServers: (array) ($data['mcp_servers'] ?? []),
            slashCommands: (array) ($data['slash_commands'] ?? []),
            outputStyle: (string) ($data['output_style'] ?? ''),
            skills: (array) ($data['skills'] ?? []),
            plugins: (array) ($data['plugins'] ?? []),
            fastModeState: $data['fast_mode_state'] ?? null,
            agents: isset($data['agents']) ? (array) $data['agents'] : null,
            betas: isset($data['betas']) ? (array) $data['betas'] : null,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseApiRetry(array $data): SDKAPIRetryMessage
    {
        $error = $data['error'] ?? [];
        $errorMsg = is_array($error)
            ? ($error['message'] ?? json_encode($error))
            : (string) $error;

        return new SDKAPIRetryMessage(
            attempt: (int) ($data['attempt'] ?? 0),
            maxRetries: (int) ($data['max_retries'] ?? 0),
            retryDelayMs: (int) ($data['retry_delay_ms'] ?? 0),
            errorStatus: isset($data['error_status']) ? (int) $data['error_status'] : null,
            error: (string) $errorMsg,
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }

    private static function parseStatus(array $data): SDKStatusMessage
    {
        return new SDKStatusMessage(
            status: (string) ($data['status'] ?? ''),
            uuid: $data['uuid'] ?? '',
            sessionId: $data['session_id'] ?? '',
        );
    }
}
