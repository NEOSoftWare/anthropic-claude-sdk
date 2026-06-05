<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Internal;

use Anthropic\ClaudeAgent\Exceptions\SpawnException;

/**
 * Находит бинарник `claude` (Claude Code CLI) для текущей платформы.
 *
 * Порядок поиска:
 *  1. $override — задан явно через QueryOptions::$claudePathOverride
 *  2. CLAUDE_PATH env
 *  3. Bundled binary: bin/{platform}/claude[.exe]  (установлен BinaryInstaller)
 *  4. vendor/bin/claude[.exe]  (симлинк Composer, когда пакет установлен как зависимость)
 *  5. `which claude` / `where claude`  (системный PATH)
 *  6. Стандартные пути установки для macOS, Linux, Windows
 *
 * @internal
 */
final class PlatformDetector
{
    private static string $projectRoot = '';

    private const DEFAULT_PATHS = [
        'Darwin'  => ['/usr/local/bin/claude', '/opt/homebrew/bin/claude', '/usr/bin/claude'],
        'Linux'   => ['/usr/local/bin/claude', '/usr/bin/claude', '/home/linuxbrew/.linuxbrew/bin/claude'],
        'Windows' => ['C:\\Program Files\\Claude\\claude.exe'],
    ];

    public static function resolveBinaryPath(?string $override): string
    {
        if ($override !== null) {
            if (! file_exists($override)) {
                throw new SpawnException("claudePathOverride указывает на несуществующий файл: {$override}");
            }
            if (! is_executable($override)) {
                throw new SpawnException("claudePathOverride существует, но не исполняем: {$override}");
            }
            return $override;
        }

        $fromEnv = getenv('CLAUDE_PATH');
        if ($fromEnv !== false && $fromEnv !== '') {
            if (! file_exists($fromEnv)) {
                throw new SpawnException("CLAUDE_PATH указывает на несуществующий файл: {$fromEnv}");
            }
            return $fromEnv;
        }

        // Bundled binary (установлен через BinaryInstaller при composer install)
        $bundled = self::bundledBinaryPath();
        if ($bundled !== null) {
            return $bundled;
        }

        // Системный PATH
        $fromWhich = self::findInPath();
        if ($fromWhich !== null) {
            return $fromWhich;
        }

        // Известные пути установки
        foreach (self::DEFAULT_PATHS[PHP_OS_FAMILY] ?? [] as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        throw new SpawnException(
            "Бинарник `claude` не найден.\n" .
            "Варианты:\n" .
            "  1. composer install  (скачает bundled binary автоматически)\n" .
            "  2. Установите Claude Code: https://claude.ai/download\n" .
            "  3. Укажите путь через QueryOptions::\$claudePathOverride или env CLAUDE_PATH"
        );
    }

    /**
     * Возвращает путь к bundled бинарнику, если он установлен BinaryInstaller-ом.
     *
     * Проверяет два места:
     *  1. bin/{platform}/claude[.exe]  — внутри пакета (локальная разработка)
     *  2. ../../bin/claude[.exe]       — vendor/bin/ (когда установлен как зависимость)
     */
    public static function bundledBinaryPath(): ?string
    {
        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'claude.exe' : 'claude';

        // 1. Платформенный подкаталог внутри пакета: bin/{platform}/claude
        try {
            $platform = self::detectPlatform();
            $path = self::projectRoot()
                . DIRECTORY_SEPARATOR . 'bin'
                . DIRECTORY_SEPARATOR . $platform
                . DIRECTORY_SEPARATOR . $binaryName;

            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        } catch (\Throwable) {
            // неизвестная платформа — пропускаем
        }

        // 2. vendor/bin/claude — стандартный симлинк Composer
        // projectRoot() = vendor/neosoftware/anthropic-claude-sdk → два уровня вверх = vendor/
        $vendorBin = dirname(self::projectRoot(), 2)
            . DIRECTORY_SEPARATOR . 'bin'
            . DIRECTORY_SEPARATOR . $binaryName;

        if (file_exists($vendorBin) && is_executable($vendorBin)) {
            return $vendorBin;
        }

        return null;
    }

    /**
     * Определяет платформу в формате npm: darwin-x64, darwin-arm64,
     * linux-x64, linux-x64-musl, win32-x64, …
     */
    public static function detectPlatform(): string
    {
        $arch = strtolower(php_uname('m'));

        $normalizedArch = match (true) {
            in_array($arch, ['x86_64', 'amd64'], true)  => 'x64',
            in_array($arch, ['aarch64', 'arm64'], true) => 'arm64',
            default => throw new SpawnException("Неподдерживаемая архитектура CPU: {$arch}"),
        };

        return match (PHP_OS_FAMILY) {
            'Darwin'  => "darwin-{$normalizedArch}",
            'Windows' => "win32-{$normalizedArch}",
            'Linux'   => self::detectLinuxPlatform($normalizedArch),
            default   => throw new SpawnException("Неподдерживаемая ОС: " . PHP_OS_FAMILY),
        };
    }

    private static function detectLinuxPlatform(string $arch): string
    {
        // Определяем musl vs glibc через вывод ldd
        $ldd = @shell_exec('ldd --version 2>&1') ?? '';
        if (stripos($ldd, 'musl') !== false) {
            return "linux-{$arch}-musl";
        }

        // Проверяем наличие glibc через libc.so
        $glibcPaths = [
            "/lib/x86_64-linux-gnu/libc.so.6",
            "/lib/aarch64-linux-gnu/libc.so.6",
            "/lib64/libc.so.6",
            "/lib/libc.so.6",
        ];
        foreach ($glibcPaths as $p) {
            if (file_exists($p)) {
                return "linux-{$arch}";
            }
        }

        // По умолчанию musl (более переносимый)
        return "linux-{$arch}-musl";
    }

    /** Ищет `claude` в системном PATH. */
    private static function findInPath(): ?string
    {
        $cmd    = PHP_OS_FAMILY === 'Windows' ? 'where claude 2>NUL' : 'which claude 2>/dev/null';
        $output = @shell_exec($cmd);
        if ($output === null) {
            return null;
        }

        $path = trim(explode(PHP_EOL, $output)[0]);
        if ($path !== '' && file_exists($path) && is_executable($path)) {
            return $path;
        }

        return null;
    }

    /** Возвращает корень пакета (директория с composer.json). */
    public static function projectRoot(): string
    {
        if (self::$projectRoot === '') {
            // src/Internal/PlatformDetector.php → два уровня вверх
            self::$projectRoot = dirname(__DIR__, 2);
        }
        return self::$projectRoot;
    }
}
