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

namespace BrowserDetectorTest\Parser\Header;

use BrowserDetector\Loader\MappingfileLoaderInterface;
use BrowserDetector\Parser\Header\UseragentDeviceCode;
use BrowserDetectorTest\CpuTimeLimit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use UaNormalizer\Normalizer\NormalizerInterface;
use UaParser\DeviceParserInterface;

use function ini_set;
use function mb_strtolower;
use function sprintf;
use function str_repeat;

#[CoversClass(className: UseragentDeviceCode::class)]
final class UseragentDeviceCodeTest extends TestCase
{
    /** @throws Exception */
    #[DataProvider(methodName: 'providerUa1')]
    public function testWithUasWithoutDeviceCode(string $value, string $expected): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::never())
            ->method('parse');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::never())
            ->method('init');
        $mappingFileParser
            ->expects(self::never())
            ->method('getItem');

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willReturn($value);

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        self::assertTrue($useragentDeviceCode->hasDeviceCode($value));
        self::assertSame(
            $expected,
            $useragentDeviceCode->getDeviceCode($value),
        );
    }

    /**
     * @return array<int, array<int, string>>
     *
     * @throws void
     */
    public static function providerUa1(): array
    {
        return [
            ['WhatsApp/2.2587.9 A', 'unknown=general mobile phone'],
            ['WhatsApp/2.2587.9 W', 'unknown=windows desktop'],
            ['WhatsApp/2.2587.9 i', 'apple=general apple device'],
            ['WhatsApp/2.2587.9 N', 'apple=macintosh'],
            ['WhatsApp/2.2587.9/i', 'apple=general apple device'],
        ];
    }

    /** @throws Exception */
    public function testWithUas2(): void
    {
        $value = 'WhatsApp/2.2587.9 A';

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::never())
            ->method('parse');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::never())
            ->method('init');
        $mappingFileParser
            ->expects(self::never())
            ->method('getItem');

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willReturn('');

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        self::assertTrue($useragentDeviceCode->hasDeviceCode($value));
        self::assertNull(
            $useragentDeviceCode->getDeviceCode($value),
        );
    }

    /** @throws Exception */
    public function testWithUas3(): void
    {
        $value = 'WhatsApp/2.2587.9 A';

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::never())
            ->method('parse');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::never())
            ->method('init');
        $mappingFileParser
            ->expects(self::never())
            ->method('getItem');

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willThrowException(new \UaNormalizer\Normalizer\Exception\Exception('x'));

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        self::assertTrue($useragentDeviceCode->hasDeviceCode($value));
        self::assertNull(
            $useragentDeviceCode->getDeviceCode($value),
        );
    }

    /** @throws Exception */
    public function testWithUas4(): void
    {
        $value  = 'A/8.1.0/ANS/L51/msm8909/unknown/QCX3/l3584062258010650401/-/+490760838/-/ANS/110712/110713/-/2.5/1/W';
        $value2 = 'A/8.1.0/ANS/L51/msm8909/unknown/QCX3/l3584062258010650401/-/+490760838/-/ANS/110712/110713/-/2.5/1';

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::once())
            ->method('parse')
            ->with($value)
            ->willReturn('');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::once())
            ->method('init');
        $mappingFileParser
            ->expects(self::exactly(2))
            ->method('getItem')
            ->willReturnMap(
                [
                    [mb_strtolower($value2), null],
                    [mb_strtolower($value), null],
                ],
            );

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willReturn($value);

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        self::assertTrue($useragentDeviceCode->hasDeviceCode($value));
        self::assertNull(
            $useragentDeviceCode->getDeviceCode($value),
        );
    }

    /**
     * The capture has to reach the mapping file unchanged, otherwise the lookup for the expected code fails and
     * the device parser (expected never) is asked instead.
     *
     * @throws Exception
     */
    #[DataProvider(methodName: 'providerCapturedDeviceCodes')]
    #[DataProvider(methodName: 'providerBacktrackingInputs')]
    public function testDeviceCodeIsCaptured(string $value, string $expectedFind): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::never())
            ->method('parse');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::once())
            ->method('init');
        $mappingFileParser
            ->expects(self::atLeastOnce())
            ->method('getItem')
            ->willReturnCallback(
                static fn (string $find): string | null => $find === $expectedFind ? 'test=device' : null,
            );

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willReturn($value);

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        self::assertSame('test=device', $useragentDeviceCode->getDeviceCode($value));
    }

    /**
     * real user agents for the patterns rewritten against CWE-1333
     *
     * @return array<string, array{string, string}>
     *
     * @throws void
     */
    public static function providerCapturedDeviceCodes(): array
    {
        return [
            'samsung- opera' => [
                'SAMSUNG-SM-B312E Opera/9.80 (J2ME/MIDP; Opera Mini/4.5.35503/35.6368; U; en) Presto/2.8.119 Version/11.10',
                'sm-b312e opera',
            ],
            'build' => ['SM-G960F Build/R16NW', 'sm-g960f'],
            'portalmmm' => ['portalmmm/2.0 N600i(c100;TB)', 'n600i'],
            'syncml' => ['SAMSUNG SGH-E250 SyncML_DM Client', 'sgh-e250'],
            'tizen' => [
                'Mozilla/5.0 (SAMSUNG; SAMSUNG-GT-I9500/1.0; U; Tizen/1.0 like Android; xx) AppleWebKit/535.7 (KHTML, like Gecko) SLP Browser/1.0 Mobile',
                'samsung-gt-i9500',
            ],
            // the first prefix on the line fails; the second matches through its run that spans a line break
            'tizen run over a line break' => [
                "Mozilla/5.0 (SAMSUNG; a) Mozilla/5.0 (SAMSUNG; GT-I9500\n Tizen/1.0 like Android; xx)",
                'gt-i9500',
            ],
            // the first "samsung-" on the line fails; the second matches through its run that spans a line break
            'samsung- run over a line break' => ["SAMSUNG-a) SAMSUNG-GT-E2550\n Opera", 'gt-e2550'],
            // the first "samsung " on the line fails; the second matches through its run that spans a line break
            'syncml run over a line break' => ["SAMSUNG a) SAMSUNG SGH-E250\n SyncML_DM Client", 'sgh-e250'],
            'aliexpress' => [
                'M2003J15SC(Android/11) AliApp(AliExpress/8.5.1) Weex/0.26.4.9-ae vercode/307 1080x2110',
                'm2003j15sc',
            ],
            'j2me opera' => [
                'MAUI_WAP_Browser; Lava ARC One Opera/9.80 (J2ME/MIDP; Opera Mini/4.4.29476/28.2766; U; en) Presto/2.8.119 Version/11.10',
                'lava arc one',
            ],
        ];
    }

    /**
     * CWE-1333 regression: before the fix these inputs exhausted the PCRE backtrack limit, preg_match() returned
     * false and the device code "a" was never captured
     *
     * @return array<string, array{string, string}>
     *
     * @throws void
     */
    public static function providerBacktrackingInputs(): array
    {
        return [
            'backtracking: samsung- opera' => ['SAMSUNG-A Opera' . str_repeat('a', 8000), 'a'],
            'backtracking: syncml' => ['SAMSUNG A SyncML_DM Client' . str_repeat('a', 8000), 'a'],
            'backtracking: portalmmm' => ['portalmmm/1.0 a(' . str_repeat('a', 8000), 'a'],
        ];
    }

    /**
     * CWE-1333 regression: without PCRE JIT the old j2me, tizen and samsung patterns needed seconds of CPU time for
     * these inputs (quadratic backtracking), now the whole method takes milliseconds. JIT is switched off in a
     * separate process, so the test also catches the old patterns where JIT is available; CPU time keeps it stable on
     * busy CI runners.
     *
     * @throws Exception
     * @throws RuntimeException
     */
    #[DataProvider(methodName: 'providerBacktrackingInputsWithoutJit')]
    #[RunInSeparateProcess]
    public function testBacktrackingInputWithoutJit(string $value): void
    {
        $limit = CpuTimeLimit::scaled(0.5);

        ini_set('pcre.jit', '0');

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::never())
            ->method('info');
        $logger
            ->expects(self::never())
            ->method('notice');
        $logger
            ->expects(self::never())
            ->method('warning');
        $logger
            ->expects(self::never())
            ->method('error');
        $logger
            ->expects(self::never())
            ->method('critical');
        $logger
            ->expects(self::never())
            ->method('alert');
        $logger
            ->expects(self::never())
            ->method('emergency');

        $deviceParser = $this->createMock(DeviceParserInterface::class);
        $deviceParser
            ->expects(self::once())
            ->method('parse')
            ->with($value)
            ->willReturn('');

        $mappingFileParser = $this->createMock(MappingfileLoaderInterface::class);
        $mappingFileParser
            ->expects(self::once())
            ->method('init');
        $mappingFileParser
            ->expects(self::atLeastOnce())
            ->method('getItem')
            ->willReturn(null);

        $normalizer = $this->createMock(NormalizerInterface::class);
        $normalizer
            ->expects(self::once())
            ->method('normalize')
            ->with($value)
            ->willReturn($value);

        $useragentDeviceCode = new UseragentDeviceCode(
            deviceParser: $deviceParser,
            normalizer: $normalizer,
            mappingFileParser: $mappingFileParser,
            logger: $logger,
            autoUpdate: false,
        );

        $start = CpuTimeLimit::now();
        $code  = $useragentDeviceCode->getDeviceCode($value);
        $took  = CpuTimeLimit::now() - $start;

        self::assertNull($code);

        self::assertLessThan(
            $limit,
            $took,
            sprintf('getDeviceCode took %.3f s of CPU time, limit %.3f s', $took, $limit),
        );
    }

    /**
     * @return array<string, array<int, string>>
     *
     * @throws void
     */
    public static function providerBacktrackingInputsWithoutJit(): array
    {
        return [
            'j2me opera' => ['devicecode operaj2me' . str_repeat('midp', 6000) . "\0"],
            'tizen prefix repeated' => [str_repeat('mozilla/5.0 (samsung; ', 2182)],
            // every "samsung-" / "samsung " rescanned the rest of the input
            'samsung- prefix repeated' => [str_repeat('samsung- ', 4000)],
            'syncml prefix repeated' => [str_repeat('samsung ', 4000) . ";\n syncml_dm client"],
            // every position inside the run rescanned it up to the ")"
            'aliexpress run' => [str_repeat('a', 64000) . ')'],
        ];
    }
}
