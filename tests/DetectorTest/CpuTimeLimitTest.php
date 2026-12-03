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

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** the helper lives in tests/, which is not part of the coverage source */
#[CoversNothing]
final class CpuTimeLimitTest extends TestCase
{
    /** @throws ExpectationFailedException */
    public function testScaledAppliesFactor(): void
    {
        self::assertSame(0.5 * CpuTimeLimit::FACTOR, CpuTimeLimit::scaled(0.5));
    }

    /** @throws ExpectationFailedException */
    public function testFactorIsPositive(): void
    {
        self::assertGreaterThan(0.0, CpuTimeLimit::FACTOR);
    }

    /**
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function testNowIsMonotonic(): void
    {
        $first  = CpuTimeLimit::now();
        $second = CpuTimeLimit::now();

        self::assertGreaterThanOrEqual(0.0, $first);
        self::assertGreaterThanOrEqual($first, $second);
    }
}
