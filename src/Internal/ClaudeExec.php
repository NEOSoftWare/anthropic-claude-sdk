<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Internal;

use Anthropic\ClaudeAgent\Exceptions\SpawnException;
use Anthropic\ClaudeAgent\Types\Options\QueryOptions;

/**
 * Запускает бинарник `claude` как подпроцесс, пишет промпт в stdin
 * и читает JSONL-события из stdout построчно.
 *
 * Вызов соответствует:
 *   claude --print --output-format stream-json [options...]
 * stdin ← prompt
 * stdout → JSONL (по одному SDKMessage на строку)
 *
 * @internal
 */
final class ClaudeExec
{
    private string $binaryPath;

    public function __construct(private readonly QueryOptions $options)
    {
        $this->binaryPath = PlatformDetector::resolveBinaryPath($options->claudePathOverride);
    }

    /**
     * Запускает claude, отдаёт SDKMessage-объекты через генератор.
     *
     * @return \Generator<int, object, mixed, void>
     *
     * @throws SpawnException
     */
    public function run(string $prompt): \Generator
    {
        $stderrFile = tempnam(sys_get_temp_dir(), 'claude-stderr-');

        $process = null;
        $stdin   = null;
        $stdout  = null;

        try {
            $args = $this->buildArgs();
            $env  = $this->buildEnv();

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', $stderrFile, 'a'],
            ];

            $process = proc_open(
                array_merge([$this->binaryPath], $args),
                $descriptors,
                $pipes,
                $this->options->cwd ?? getcwd() ?: null,
                $env,
            );

            if (! is_resource($process)) {
                throw new SpawnException("Не удалось запустить claude: {$this->binaryPath}");
            }

            [$stdin, $stdout] = $pipes;

            fwrite($stdin, $prompt);
            fclose($stdin);
            $stdin = null;

            $deadline = $this->options->timeoutSeconds !== null
                ? time() + $this->options->timeoutSeconds
                : null;

            while (true) {
                if ($deadline !== null) {
                    $remaining = $deadline - time();
                    if ($remaining <= 0) {
                        throw new SpawnException(
                            "Claude процесс завис, таймаут {$this->options->timeoutSeconds}s."
                        );
                    }
                    $read  = [$stdout];
                    $write = $except = [];
                    $ready = stream_select($read, $write, $except, $remaining);
                    if ($ready === false || $ready === 0) {
                        throw new SpawnException(
                            "Claude процесс завис, таймаут {$this->options->timeoutSeconds}s."
                        );
                    }
                }

                $line = fgets($stdout);
                if ($line === false) {
                    break;
                }

                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                yield MessageFactory::fromJson($line);
            }

            fclose($stdout);
            $stdout = null;

            $exitCode = proc_close($process);
            $process  = null;

            if ($exitCode !== 0) {
                $stderr = is_file($stderrFile) ? trim((string) file_get_contents($stderrFile)) : '';
                throw new SpawnException(
                    "Claude завершился с кодом {$exitCode}"
                    . ($stderr !== '' ? ": {$stderr}" : '')
                );
            }
        } finally {
            if ($stdin !== null && is_resource($stdin)) {
                fclose($stdin);
            }
            if ($stdout !== null && is_resource($stdout)) {
                fclose($stdout);
            }
            if ($process !== null && is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            if (is_file($stderrFile)) {
                unlink($stderrFile);
            }
        }
    }

    /** @return string[] */
    private function buildArgs(): array
    {
        $args = ['--print', '--output-format', 'stream-json'];

        if ($this->options->model !== null) {
            $args[] = '--model';
            $args[] = $this->options->model;
        }

        if ($this->options->permissionMode !== null) {
            $args[] = '--permission-mode';
            $args[] = $this->options->permissionMode;
        }

        if ($this->options->allowedTools !== null) {
            $args[] = '--allowedTools';
            $args[] = implode(',', $this->options->allowedTools);
        }

        if ($this->options->disallowedTools !== null) {
            $args[] = '--disallowedTools';
            $args[] = implode(',', $this->options->disallowedTools);
        }

        if ($this->options->tools !== null) {
            $args[] = '--tools';
            $args[] = implode(',', $this->options->tools);
        }

        if ($this->options->maxTurns !== null) {
            $args[] = '--max-turns';
            $args[] = (string) $this->options->maxTurns;
        }

        if ($this->options->maxBudgetUsd !== null) {
            $args[] = '--max-budget-usd';
            $args[] = (string) $this->options->maxBudgetUsd;
        }

        if ($this->options->resume !== null) {
            $args[] = '--resume';
            $args[] = $this->options->resume;
        }

        if ($this->options->continue === true) {
            $args[] = '--continue';
        }

        if ($this->options->sessionId !== null) {
            $args[] = '--session-id';
            $args[] = $this->options->sessionId;
        }

        if ($this->options->additionalDirectories !== null) {
            foreach ($this->options->additionalDirectories as $dir) {
                $args[] = '--add-dir';
                $args[] = $dir;
            }
        }

        if ($this->options->mcpServers !== null) {
            $args[] = '--mcp-config';
            $args[] = json_encode($this->options->mcpServers, JSON_THROW_ON_ERROR);
        }

        if ($this->options->persistSession === false) {
            $args[] = '--no-session-persistence';
        }

        if ($this->options->maxThinkingTokens !== null) {
            $args[] = '--max-thinking-tokens';
            $args[] = (string) $this->options->maxThinkingTokens;
        }

        if ($this->options->effort !== null) {
            $args[] = '--effort';
            $args[] = $this->options->effort;
        }

        if ($this->options->thinking !== null) {
            $args[] = '--thinking';
            $args[] = json_encode($this->options->thinking, JSON_THROW_ON_ERROR);
        }

        if ($this->options->fallbackModel !== null) {
            $args[] = '--fallback-model';
            $args[] = $this->options->fallbackModel;
        }

        if ($this->options->betas !== null) {
            foreach ($this->options->betas as $beta) {
                $args[] = '--betas';
                $args[] = $beta;
            }
        }

        if ($this->options->agent !== null) {
            $args[] = '--agent';
            $args[] = $this->options->agent;
        }

        if ($this->options->allowDangerouslySkipPermissions === true) {
            $args[] = '--allow-dangerously-skip-permissions';
        }

        if ($this->options->permissionPromptToolName !== null) {
            $args[] = '--permission-prompt-tool';
            $args[] = $this->options->permissionPromptToolName;
        }

        if ($this->options->forkSession === true) {
            $args[] = '--fork-session';
        }

        if ($this->options->resumeSessionAt !== null) {
            $args[] = '--resume-session-at';
            $args[] = $this->options->resumeSessionAt;
        }

        if ($this->options->includeHookEvents === true) {
            $args[] = '--include-hook-events';
        }

        if ($this->options->includePartialMessages === true) {
            $args[] = '--include-partial-messages';
        }

        if ($this->options->verbose === true) {
            $args[] = '--verbose';
        }

        if ($this->options->outputFormat !== null) {
            if (($this->options->outputFormat['type'] ?? '') === 'json_schema') {
                $args[] = '--json-schema';
                $args[] = json_encode($this->options->outputFormat['schema'] ?? [], JSON_THROW_ON_ERROR);
            }
        }

        if ($this->options->settings !== null) {
            $args[] = '--settings';
            $args[] = is_string($this->options->settings)
                ? $this->options->settings
                : json_encode($this->options->settings, JSON_THROW_ON_ERROR);
        }

        if ($this->options->taskBudget !== null) {
            $args[] = '--task-budget';
            $args[] = (string) ($this->options->taskBudget['total'] ?? 0);
        }

        if ($this->options->plugins !== null) {
            foreach ($this->options->plugins as $plugin) {
                if (is_array($plugin) && ($plugin['type'] ?? '') === 'local' && isset($plugin['path'])) {
                    $args[] = '--plugin-dir';
                    $args[] = $plugin['path'];
                }
            }
        }

        if ($this->options->extraArgs !== null) {
            foreach ($this->options->extraArgs as $key => $value) {
                $args[] = "--{$key}";
                if ($value !== null) {
                    $args[] = $value;
                }
            }
        }

        return $args;
    }

    /** @return array<string, string> */
    private function buildEnv(): array
    {
        $env = $this->options->env !== null
            ? $this->options->env
            : array_filter(getenv(), static fn($v) => $v !== false);

        if ($this->options->apiKey !== null) {
            $env['ANTHROPIC_API_KEY'] = $this->options->apiKey;
        }

        if ($this->options->clientApp !== null) {
            $env['CLAUDE_AGENT_SDK_CLIENT_APP'] = $this->options->clientApp;
        }

        return $env;
    }
}
