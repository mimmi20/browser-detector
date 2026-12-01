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

namespace BrowserDetectorTest\Parser;

use BrowserDetector\Data\Os;
use BrowserDetector\Parser\PlatformParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function getrusage;
use function ini_get;
use function sprintf;
use function str_repeat;

#[CoversClass(className: PlatformParser::class)]
final class PlatformParserTest extends TestCase
{
    /**
     * @throws ExpectationFailedException
     * @throws Exception
     */
    public function testParse(): void
    {
        $useragent = 'test-agent';

        $platformParser = new PlatformParser();
        $os             = $platformParser->parse($useragent);

        self::assertSame(Os::unknown, $os);
    }

    /**
     * @throws ExpectationFailedException
     * @throws Exception
     */
    public function testParse2(): void
    {
        $useragent = 'Mozilla/5.0 (Fuchsia) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 CrKey/1.56.500000';

        $platformParser = new PlatformParser();
        $os             = $platformParser->parse($useragent);

        self::assertSame(Os::fuchsia, $os);
    }

    /**
     * @throws ExpectationFailedException
     * @throws Exception
     */
    public function testParse3(): void
    {
        $useragent = 'Nokia 2660 Flip;Dorado WAP-Browser/1.0.0';

        $platformParser = new PlatformParser();
        $os             = $platformParser->parse($useragent);

        self::assertSame(Os::series30, $os);
    }

    /**
     * @throws ExpectationFailedException
     * @throws Exception
     */
    public function testParse4(): void
    {
        $useragent = 'Mozilla/5.0 (compatible; MRE-Leadmaschine/1.0; Kontakt: Mutumane Real Estate)';

        $platformParser = new PlatformParser();
        $os             = $platformParser->parse($useragent);

        self::assertSame(Os::unknown, $os);
    }

    /**
     * real user agents for the patterns rewritten against CWE-1333
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[DataProvider(methodName: 'providerRewrittenPatterns')]
    public function testRewrittenPatterns(string $useragent, Os $expected): void
    {
        $platformParser = new PlatformParser();

        self::assertSame($expected, $platformParser->parse($useragent));
    }

    /**
     * @return array<string, array{string, Os}>
     *
     * @throws void
     */
    public static function providerRewrittenPatterns(): array
    {
        return [
            'horizon quest' => [
                'Mozilla/5.0 (X11; Linux x86_64; Quest) AppleWebKit/537.36 (KHTML, like Gecko) OculusBrowser/20.0.0.3.8.358844291 SamsungBrowser/4.0 Chrome/98.0.4758.119 VR Safari/537.36',
                Os::horizon,
            ],
            'horizon pacific' => [
                'Mozilla/5.0 (Linux; Android 7.1.2; Pacific Build/N2G48H) AppleWebKit/537.36 (KHTML, like Gecko) OculusBrowser/4.6.0.114370170 SamsungBrowser/4.0 Chrome/61.0.3163.141 Mobile VR Safari/537.36',
                Os::horizon,
            ],
            'android go' => [
                'Mozilla/5.0 (Linux; Android 10; Infinix X657 Build/QP1A.190711.020; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/133.0.6943.121 Mobile Safari/537.36 NSTNWV/3.117.719827547.release.go',
                Os::androidGo,
            ],
        ];
    }

    /**
     * CWE-1333 regression: with the old patterns these inputs cost 2-4 s of CPU time (quadratic backtracking),
     * now the whole parse takes milliseconds. CPU time is measured instead of wall time to stay stable on busy
     * CI runners; the limit leaves a wide margin on both sides.
     *
     * Without PCRE JIT another pattern of the parser (the "fire os" one) is still quadratic on these inputs, so
     * the timing is only meaningful with JIT, which is PHP's default.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[DataProvider(methodName: 'providerBacktrackingInputs')]
    public function testBacktrackingInputsAreParsedInLinearTime(string $useragent, Os $expected): void
    {
        if (!ini_get('pcre.jit')) {
            self::markTestSkipped('needs PCRE JIT, see the docblock');
        }

        $platformParser = new PlatformParser();

        $start = self::cpuTime();
        $os    = $platformParser->parse($useragent);
        $took  = self::cpuTime() - $start;

        self::assertSame($expected, $os);
        self::assertLessThan(0.25, $took, sprintf('parsing took %.3f s of CPU time', $took));
    }

    /**
     * @return array<string, array{string, Os}>
     *
     * @throws void
     */
    public static function providerBacktrackingInputs(): array
    {
        return [
            'android go digits' => ['Mozilla/5.0 (Linux; Android ' . str_repeat('1', 65536) . '!', Os::android],
            'horizon quest' => [str_repeat('quest', 25600) . "\n", Os::unknown],
        ];
    }

    /** @throws void */
    private static function cpuTime(): float
    {
        $usage = getrusage();

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1_000_000;
    }
}
