<?php

declare(strict_types=1);

namespace Anthropic\ClaudeAgent\Internal;

/**
 * Composer post-install/post-update скрипт, который скачивает платформенный
 * бинарник `claude` из npm-реестра и устанавливает его в bin/ пакета.
 *
 * npm-пакеты с бинарниками: @anthropic-ai/claude-agent-sdk-{platform}
 * Структура tgz: package/claude  (или package/claude.exe на Windows)
 *
 * Версия берётся из реестра npm (@anthropic-ai/claude-agent-sdk latest).
 * Переопределяется через env CLAUDE_BINARY_VERSION.
 *
 * @internal
 */
final class BinaryInstaller
{
    private const FALLBACK_VERSION = '0.2.119';

    private const NPM_PACKAGE = '@anthropic-ai/claude-agent-sdk';

    /**
     * Точка входа для Composer (post-install-cmd / post-update-cmd).
     *
     * @param \Composer\Script\Event $event
     */
    public static function install(object $event): void
    {
        try {
            $binDir = (string) $event->getComposer()->getConfig()->get('bin-dir');
        } catch (\Throwable) {
            $binDir = '';
        }
        self::installWithBinDir($binDir, $event->getIO());
    }

    /**
     * Точка входа для Composer Plugin (POST_PACKAGE_INSTALL / POST_PACKAGE_UPDATE).
     */
    public static function installWithBinDir(string $binDir, object $io): void
    {
        try {
            $platform = PlatformDetector::detectPlatform();
        } catch (\Throwable $e) {
            $io->writeError('  <warning>Claude installer: ' . $e->getMessage() . '</warning>');
            return;
        }

        $binaryName  = PHP_OS_FAMILY === 'Windows' ? 'claude.exe' : 'claude';
        $packageRoot = PlatformDetector::projectRoot();
        $binDest     = $packageRoot . '/bin/' . $platform . '/' . $binaryName;

        // Уже установлен — только обновить ссылку в vendor/bin
        if (file_exists($binDest) && is_executable($binDest)) {
            $io->write('  - Claude binary already present, skipping download.');
            self::linkBin($binDir, $binDest, $binaryName, $io);
            return;
        }

        $version = self::resolveVersion($io);
        $io->write("  - Downloading Claude binary <info>{$platform}</info> v<info>{$version}</info> …");

        $tarball = self::downloadTarball($platform, $version, $io);
        if ($tarball === null) {
            return;
        }

        try {
            self::extractAndInstall($tarball, $platform, $binaryName, $binDest, $io);
        } catch (\Throwable $e) {
            $io->writeError('  <error>Claude installer: ' . $e->getMessage() . '</error>');
            return;
        } finally {
            if (is_file($tarball)) {
                unlink($tarball);
            }
        }

        self::linkBin($binDir, $binDest, $binaryName, $io);
    }

    // -------------------------------------------------------------------------

    private static function resolveVersion(object $io): string
    {
        $envVersion = getenv('CLAUDE_BINARY_VERSION');
        if ($envVersion !== false && $envVersion !== '') {
            return $envVersion;
        }

        $url  = 'https://registry.npmjs.org/' . self::NPM_PACKAGE . '/latest';
        $json = self::httpGet($url, 15);

        if ($json !== null) {
            $data = json_decode($json, true);
            // Платформенные npm-пакеты версионируются так же, как сам SDK (поле version)
            if (isset($data['version']) && is_string($data['version'])) {
                return $data['version'];
            }
        }

        $io->write('  <comment>Не удалось получить версию из npm, используется ' . self::FALLBACK_VERSION . '</comment>');
        return self::FALLBACK_VERSION;
    }

    private static function downloadTarball(string $platform, string $version, object $io): ?string
    {
        // URL: https://registry.npmjs.org/@anthropic-ai/claude-agent-sdk-{platform}/-/claude-agent-sdk-{platform}-{version}.tgz
        $pkgName = 'claude-agent-sdk-' . $platform;
        $url     = "https://registry.npmjs.org/@anthropic-ai/{$pkgName}/-/{$pkgName}-{$version}.tgz";
        $tmpTgz  = tempnam(sys_get_temp_dir(), 'claude-dl-') . '.tgz';

        $io->write("    URL: <comment>{$url}</comment>");

        $data = self::httpGet($url, 180);
        if ($data === null) {
            $io->writeError("  <error>Claude installer: не удалось скачать {$url}</error>");
            return null;
        }

        file_put_contents($tmpTgz, $data);
        return $tmpTgz;
    }

    private static function extractAndInstall(
        string $tarball,
        string $platform,
        string $binaryName,
        string $dest,
        object $io,
    ): void {
        $tmpDir = sys_get_temp_dir() . '/claude-extract-' . uniqid('', true);
        mkdir($tmpDir, 0755, true);

        try {
            self::extractTarball($tarball, $tmpDir);

            // npm tgz: все файлы лежат под package/
            $innerPath = $tmpDir . '/package/' . $binaryName;

            if (! file_exists($innerPath)) {
                // Fallback: ищем по всему дереву
                $innerPath = self::findBinary($tmpDir, $binaryName)
                    ?? throw new \RuntimeException(
                        "Бинарник '{$binaryName}' не найден в tarball."
                    );
            }

            $destDir = dirname($dest);
            if (! is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            if (! copy($innerPath, $dest)) {
                throw new \RuntimeException("Не удалось скопировать бинарник в {$dest}");
            }

            chmod($dest, 0755);
        } finally {
            self::removeDir($tmpDir);
        }

        $io->write("  - Claude binary installed → <info>{$dest}</info>");
    }

    private static function extractTarball(string $tarball, string $destDir): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $out  = [];
            $code = 0;
            exec('tar -xzf ' . escapeshellarg($tarball) . ' -C ' . escapeshellarg($destDir) . ' 2>&1', $out, $code);

            if ($code !== 0) {
                throw new \RuntimeException('tar: ' . implode("\n", $out));
            }
            return;
        }

        // Windows: PharData
        $tarFile = substr($tarball, 0, -4);
        (new \PharData($tarball))->decompress();
        (new \PharData($tarFile))->extractTo($destDir);
        if (is_file($tarFile)) {
            unlink($tarFile);
        }
    }

    private static function findBinary(string $dir, string $binaryName): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $out  = [];
            exec('find ' . escapeshellarg($dir) . ' -name ' . escapeshellarg($binaryName) . ' -type f 2>/dev/null', $out);
            return $out[0] ?? null;
        }

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() === $binaryName) {
                return $file->getPathname();
            }
        }
        return null;
    }

    private static function linkBin(string $binDir, string $binPath, string $binaryName, object $io): void
    {
        if ($binDir === '') {
            return;
        }

        if (! is_dir($binDir)) {
            mkdir($binDir, 0755, true);
        }

        $link = $binDir . DIRECTORY_SEPARATOR . $binaryName;

        if (is_link($link) || file_exists($link)) {
            unlink($link);
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            if (! symlink($binPath, $link)) {
                copy($binPath, $link);
                chmod($link, 0755);
            }
        } else {
            copy($binPath, $link);
        }

        $io->write("  - Claude binary linked → <info>{$link}</info>");
    }

    /**
     * HTTP GET через cURL (приоритет) или file_get_contents.
     * Возвращает тело ответа или null при ошибке.
     */
    private static function httpGet(string $url, int $timeoutSeconds): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => $timeoutSeconds,
                CURLOPT_USERAGENT      => 'neosoftware/anthropic-claude-sdk (composer-installer)',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body !== false && $code === 200) {
                return (string) $body;
            }
            return null;
        }

        $ctx  = stream_context_create(['http' => [
            'timeout'       => $timeoutSeconds,
            'user_agent'    => 'neosoftware/anthropic-claude-sdk (composer-installer)',
            'ignore_errors' => false,
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        return $body !== false ? $body : null;
    }

    private static function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (array_diff((array) scandir($dir), ['.', '..']) as $item) {
            $path = $dir . '/' . $item;
            is_dir($path) ? self::removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
