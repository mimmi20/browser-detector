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

use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use UnexpectedValueException;

use function getenv;
use function putenv;

/** the helper lives in tests/, which is not part of the coverage source */
#[CoversNothing]
final class CpuTimeLimitTest extends TestCase
{
    private string | false $previousFactor = false;

    /** @throws void */
    #[Override]
    protected function setUp(): void
    {
        $this->previousFactor = getenv(CpuTimeLimit::FACTOR_ENV);
    }

    /** @throws void */
    #[Override]
    protected function tearDown(): void
    {
        putenv(
            $this->previousFactor === false
                ? CpuTimeLimit::FACTOR_ENV
                : CpuTimeLimit::FACTOR_ENV . '=' . $this->previousFactor,
        );
    }

    /**
     * @throws ExpectationFailedException
     * @throws UnexpectedValueException
     */
    public function testScaledWithoutFactor(): void
    {
        putenv(CpuTimeLimit::FACTOR_ENV);

        self::assertSame(0.5, CpuTimeLimit::scaled(0.5));
    }

    /**
     * @throws ExpectationFailedException
     * @throws UnexpectedValueException
     */
    public function testScaledWithEmptyFactor(): void
    {
        putenv(CpuTimeLimit::FACTOR_ENV . '=');

        self::assertSame(0.5, CpuTimeLimit::scaled(0.5));
    }

    /**
     * @throws ExpectationFailedException
     * @throws UnexpectedValueException
     */
    public function testScaledWithFactor(): void
    {
        putenv(CpuTimeLimit::FACTOR_ENV . '=2.5');

        self::assertSame(1.25, CpuTimeLimit::scaled(0.5));
    }

    /** @throws UnexpectedValueException */
    #[DataProvider(methodName: 'providerInvalidFactor')]
    public function testScaledWithInvalidFactor(string $factor): void
    {
        putenv(CpuTimeLimit::FACTOR_ENV . '=' . $factor);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains(
            CpuTimeLimit::FACTOR_ENV . ' must be a positive number, got "' . $factor . '"',
        );

        CpuTimeLimit::scaled(0.5);
    }

    /**
     * @return array<string, array<int, string>>
     *
     * @throws void
     */
    public static function providerInvalidFactor(): array
    {
        return [
            'text' => ['fast'],
            'zero' => ['0'],
            'negative' => ['-1'],
        ];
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
