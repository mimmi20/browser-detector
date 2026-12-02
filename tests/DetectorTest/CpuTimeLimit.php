<?php

/**
 * This file is part of the browser-detector package.
 *
 * Copyright (c) 2012-2026, Thomas Mueller <mimmi20@live.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace BrowserDetectorTest;

use RuntimeException;

use function getrusage;

/**
 * CPU-time measurement and limits for the CWE-1333 (ReDoS) regression tests.
 *
 * Every limit is multiplied by FACTOR, so slow or heavily instrumented CI runners can relax all limits at once by
 * raising it. Keep the factor well below the slowdown the tests guard against (the old patterns needed 4-20 times
 * the default limit), or the tests stop catching regressions.
 */
final class CpuTimeLimit
{
    public const float FACTOR = 1.0;

    /**
     * user CPU time of the current process in seconds
     *
     * @throws RuntimeException
     */
    public static function now(): float
    {
        $usage = getrusage();

        if ($usage === false) {
            throw new RuntimeException('getrusage() failed');
        }

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1000000;
    }

    /**
     * the given limit multiplied by FACTOR
     *
     * @throws void
     */
    public static function scaled(float $seconds): float
    {
        return $seconds * self::FACTOR;
    }
}
