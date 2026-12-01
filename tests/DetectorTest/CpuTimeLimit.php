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
use UnexpectedValueException;

use function getenv;
use function getrusage;
use function is_numeric;
use function sprintf;

/**
 * CPU-time measurement and limits for the CWE-1333 (ReDoS) regression tests.
 *
 * Every limit is multiplied by the environment variable REDOS_CPU_TIME_FACTOR (default 1), so slow or heavily
 * instrumented CI runners can relax all limits at once, e.g. REDOS_CPU_TIME_FACTOR=4. Keep the factor well below
 * the slowdown the tests guard against (the old patterns needed 4-20 times the default limit), or the tests stop
 * catching regressions.
 */
final class CpuTimeLimit
{
    public const string FACTOR_ENV = 'REDOS_CPU_TIME_FACTOR';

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

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1_000_000;
    }

    /**
     * the given limit multiplied by REDOS_CPU_TIME_FACTOR
     *
     * @throws UnexpectedValueException
     */
    public static function scaled(float $seconds): float
    {
        $factor = getenv(self::FACTOR_ENV);

        if ($factor === false || $factor === '') {
            return $seconds;
        }

        if (!is_numeric($factor) || (float) $factor <= 0.0) {
            throw new UnexpectedValueException(
                sprintf('%s must be a positive number, got "%s"', self::FACTOR_ENV, $factor),
            );
        }

        return $seconds * (float) $factor;
    }
}
