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

namespace BrowserDetectorTest\Version;

use BrowserDetector\Version\ChromeOs;
use BrowserDetector\Version\Exception\NotNumericException;
use BrowserDetector\Version\NullVersion;
use BrowserDetector\Version\VersionBuilder;
use BrowserDetector\Version\VersionBuilderInterface;
use BrowserDetector\Version\VersionFactoryInterface;
use BrowserDetector\Version\VersionInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

use function assert;
use function getrusage;
use function ini_set;
use function sprintf;
use function str_repeat;

#[CoversClass(className: ChromeOs::class)]
final class ChromeOsTest extends TestCase
{
    /**
     * @throws ExpectationFailedException
     * @throws UnexpectedValueException
     * @throws Exception
     */
    #[DataProvider(methodName: 'providerVersion')]
    public function testTestdetectVersion(string $useragent, string | null $expectedVersion): void
    {
        $chromeOs = new ChromeOs(new VersionBuilder());

        $detectedVersion = $chromeOs->detectVersion($useragent);

        self::assertInstanceOf(VersionInterface::class, $detectedVersion);
        self::assertSame($expectedVersion, $detectedVersion->getVersion());
    }

    /**
     * @return array<int, array<int, string|null>>
     *
     * @throws void
     */
    public static function providerVersion(): array
    {
        return [
            [
                'Mozilla/5.0 (X11; CrOS armv7l 6812.75.2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/42.0.2311.87 Safari/537.36',
                '6812.75.2',
            ],
            [
                'Mozilla/5.0 (X11; CrOS x86_64 14.4.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/48.0.2550.0 Safari/537.36',
                '14.4.0',
            ],
            [
                'Mozilla/5.0 (X11; CrOS 14.4.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/48.0.2550.0 Safari/537.36',
                null,
            ],
            [
                'Mozilla/5.0 (X11; CrOS aarch64 11021.19.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.22 Safari/537.36',
                '11021.19.0',
            ],
            [
                'Mozilla/5.0 (Linux; Android 13; jacuzzi Build/R135-16209.50.0; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/135.0.7049.111 Mobile Safari/537.36',
                '16209.50.0',
            ],
            // the last "Build/R" of a line wins, also over an earlier "CrOS" on the same line
            [
                'Mozilla/5.0 (Linux; Android 13; jacuzzi Build/R135-16209.50.0; wv) AppleWebKit/537.36 Build/R136-16300.1.0',
                '16300.1.0',
            ],
            [
                'Mozilla/5.0 (X11; CrOS x86_64 14.4.0) AppleWebKit/537.36 jacuzzi Build/R135-16209.50.0',
                '16209.50.0',
            ],
            [
                "Mozilla/5.0 (X11; CrOS x86_64 14.4.0) AppleWebKit/537.36\njacuzzi Build/R135-16209.50.0",
                '14.4.0',
            ],
        ];
    }

    /** @throws Exception */
    public function testDetectVersionFail(): void
    {
        $notNumericException = new NotNumericException('set failed');

        $versionBuilder = $this->createMock(VersionBuilderInterface::class);
        $versionBuilder
            ->expects(self::once())
            ->method('set')
            ->with('11021.19.0')
            ->willThrowException($notNumericException);

        $chromeOs = new ChromeOs($versionBuilder);

        $detectedVersion = $chromeOs->detectVersion(
            'Mozilla/5.0 (X11; CrOS aarch64 11021.19.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/70.0.3538.22 Safari/537.36',
        );

        self::assertInstanceOf(VersionInterface::class, $detectedVersion);
        self::assertInstanceOf(NullVersion::class, $detectedVersion);
        self::assertNull($detectedVersion->getVersion());
    }

    /** @throws Exception */
    public function testDetectVersionFailSecond(): void
    {
        $notNumericException = new NotNumericException('set failed');

        $versionBuilder = $this->createMock(VersionBuilderInterface::class);
        $versionBuilder
            ->expects(self::once())
            ->method('set')
            ->with('14.4.0')
            ->willThrowException($notNumericException);

        assert($versionBuilder instanceof VersionFactoryInterface);
        $chromeOs = new ChromeOs($versionBuilder);

        $detectedVersion = $chromeOs->detectVersion(
            'Mozilla/5.0 (X11; CrOS x86_64 14.4.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/48.0.2550.0 Safari/537.36',
        );

        self::assertInstanceOf(VersionInterface::class, $detectedVersion);
        self::assertInstanceOf(NullVersion::class, $detectedVersion);
        self::assertNull($detectedVersion->getVersion());
    }

    /**
     * CWE-1333 regression: without PCRE JIT the old pattern needed seconds of CPU time for these inputs
     * (quadratic backtracking), now it takes milliseconds. JIT is switched off in a separate process, so the test
     * also catches the old pattern where JIT is available; CPU time keeps it stable on busy CI runners.
     *
     * @throws ExpectationFailedException
     * @throws UnexpectedValueException
     */
    #[DataProvider(methodName: 'providerBacktrackingInputs')]
    #[RunInSeparateProcess]
    public function testBacktrackingInputsWithoutJit(string $useragent): void
    {
        ini_set('pcre.jit', '0');

        $chromeOs = new ChromeOs(new VersionBuilder());

        $start           = self::cpuTime();
        $detectedVersion = $chromeOs->detectVersion($useragent);
        $took            = self::cpuTime() - $start;

        self::assertNull($detectedVersion->getVersion());
        self::assertLessThan(0.5, $took, sprintf('detectVersion took %.3f s of CPU time', $took));
    }

    /**
     * @return array<string, array<int, string>>
     *
     * @throws void
     */
    public static function providerBacktrackingInputs(): array
    {
        return [
            'colons' => [str_repeat(':', 16000)],
            'build/r' => [str_repeat('Build/R1-', 1778)],
        ];
    }

    /** @throws void */
    private static function cpuTime(): float
    {
        $usage = getrusage();

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1_000_000;
    }
}
