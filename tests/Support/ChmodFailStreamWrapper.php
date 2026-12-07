<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests\Support;

use Yiisoft\Files\File;

use function is_resource;
use function count;

use const STREAM_META_ACCESS;
use const DEBUG_BACKTRACE_IGNORE_ARGS;

final class ChmodFailStreamWrapper
{
    /** @var resource|null */
    public $context;

    /** @var resource|null */
    private $handle;

    /** @var array<string, int> */
    private static array $chmodCalls = [];

    public static function reset(): void
    {
        self::$chmodCalls = [];
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
    {
        $this->handle = fopen(self::path($path), $mode);
        return $this->handle !== false;
    }

    public function stream_write(string $data): int
    {
        $result = fwrite($this->handle, $data);
        return $result === false ? 0 : $result;
    }

    public function stream_read(int $count): string|false
    {
        return fread($this->handle, $count);
    }

    public function stream_eof(): bool
    {
        return feof($this->handle);
    }

    public function stream_stat(): array|false
    {
        return fstat($this->handle);
    }

    public function stream_close(): void
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
        $this->handle = null;
    }

    public function url_stat(string $path, int $flags): array|false
    {
        $real = self::path($path);
        if (!file_exists($real)) {
            return false;
        }
        return stat($real);
    }

    public function unlink(string $path): bool
    {
        $real = self::path($path);
        if (file_exists($real)) {
            return unlink($real);
        }
        return false;
    }

    public function stream_metadata(string $path, int $option, mixed $value): bool
    {
        if ($option === STREAM_META_ACCESS) {
            self::$chmodCalls[$path] = (self::$chmodCalls[$path] ?? 0) + 1;

            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6);
            $isExplicitFileChmod = false;
            for ($i = 0, $count = count($trace) - 1; $i < $count; $i++) {
                $frame = $trace[$i];
                $next = $trace[$i + 1];
                $isGlobalChmod = ($frame['function'] ?? '') === 'chmod' && !isset($frame['class']);
                $calledByFileCopy = ($next['function'] ?? '') === 'copy'
                    && ($next['class'] ?? null) === File::class;

                if ($isGlobalChmod && $calledByFileCopy) {
                    $isExplicitFileChmod = true;
                    break;
                }
            }

            // Fail explicit chmod() from File::copy().
            // Also fail repeated chmod metadata attempts (some PHP versions chmod during copy() first).
            if ($isExplicitFileChmod || self::$chmodCalls[$path] > 1) {
                return false;
            }

            return true;
        }

        return true;
    }

    private static function path(string $path): string
    {
        return sys_get_temp_dir() . '/chmodfail_' . md5($path);
    }
}
