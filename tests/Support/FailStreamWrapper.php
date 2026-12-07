<?php

declare(strict_types=1);

namespace Yiisoft\Files\Tests\Support;

use const E_USER_WARNING;

final class FailStreamWrapper
{
    /** @var resource|null */
    public $context;

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
    {
        trigger_error('Failed to open stream by wrapper.', E_USER_WARNING);
        return false;
    }
}
