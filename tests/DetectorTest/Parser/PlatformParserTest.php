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
use BrowserDetectorTest\CpuTimeLimit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use UnexpectedValueException;

use function ini_set;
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
            'fire tv stick' => [
                'Gibbon/2020.2.2.0/2020.2.2.0: Netflix/2020.2.2.0 (DEVTYPE=NFANDROID2-PRV-FIRETVSTICK2018; CERTVER=0)',
                Os::fireos,
            ],
            'harmonyos next hmos' => [
                'com.huawei.hmos.browser (2in1;OpenHarmony-6.0.2.130;HAD-W24) NetworkSDK/8.0.10.309',
                Os::harmonyosNext,
            ],
            'harmonyos next' => [
                'Mozilla/5.0 (PC; OpenHarmony 5.0; HarmonyOS 5.0) AppleWebKit/537.36 (KHTML,like Gecko) Chrome/114.0.0.0 Safari/537.36 ArkWeb/4.1.6.1 Browser/harmony360Browser/1.0.0',
                Os::harmonyosNext,
            ],
            'centos' => [
                'Mozilla/5.0 (X11; U; Linux i686; en-US; rv:1.8.0.9) Gecko/20070316 CentOS/1.5.0.9-10.el5.centos Firefox/1.5.0.9 pango-text',
                Os::centos,
            ],
            'centos el6' => ['Wget/1.12 (linux-gnu) kernel 2.6.32-504.el6.x86_64', Os::centos],
            'android tclwebkit' => ['20/tclwebkit1.0.2', Os::android],
            'android fban' => ['Mozilla/5.0 [FBAN/FB4A;FBAV/580.0.0.51.74;FBSV/12;]', Os::android],
            // the "fban" branch is anchored per line ("m" flag): a later line still matches, but "fbsv/" has to be
            // on the same line as "fban/fb4a"
            'android fban on second line' => [
                "Mozilla/5.0 [FBAN/FB4A;FBAV/1.0;]\nMozilla/5.0 [FBAN/FB4A;FBAV/1.0;FBSV/12;]",
                Os::android,
            ],
            'android fban split over lines' => ["Mozilla/5.0 [FBAN/FB4A;FBAV/1.0;]\n[FBSV/12;]", Os::unknown],
        ];
    }

    /**
     * CWE-1333 regression: with the old patterns these inputs cost seconds of CPU time (quadratic backtracking,
     * 2-4 s with PCRE JIT, more without), now the whole parse stays well below the 0.5 s limit with or without JIT.
     * CPU time is measured instead of wall time to stay stable on busy CI runners.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    #[DataProvider(methodName: 'providerBacktrackingInputs')]
    public function testBacktrackingInputsAreParsedInLinearTime(string $useragent, Os $expected): void
    {
        $limit = CpuTimeLimit::scaled(0.5);

        $platformParser = new PlatformParser();

        $start = CpuTimeLimit::now();
        $os    = $platformParser->parse($useragent);
        $took  = CpuTimeLimit::now() - $start;

        self::assertSame($expected, $os);

        self::assertLessThan(
            $limit,
            $took,
            sprintf('parsing took %.3f s of CPU time, limit %.3f s', $took, $limit),
        );
    }

    /**
     * @return array<string, array{string, Os}>
     *
     * @throws void
     */
    public static function providerBacktrackingInputs(): array
    {
        return [
            'android go digits' => [
                'Mozilla/5.0 (Linux; Android ' . str_repeat('1', 65536) . '!',
                Os::android,
            ],
            'horizon quest' => [str_repeat('quest', 25600) . "\n", Os::unknown],
        ];
    }

    /**
     * CWE-1333 regression: without PCRE JIT the old pattern needed seconds of CPU time for these inputs
     * (quadratic backtracking), now it takes milliseconds. JIT is switched off in a separate process, so the test
     * also catches the old pattern where JIT is available; CPU time keeps it stable on busy CI runners.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    #[DataProvider(methodName: 'providerBacktrackingInputsWithoutJit')]
    #[RunInSeparateProcess]
    public function testBacktrackingInputsWithoutJit(string $useragent, Os $expected): void
    {
        $limit = CpuTimeLimit::scaled(0.5);

        ini_set('pcre.jit', '0');

        $platformParser = new PlatformParser();

        $start = CpuTimeLimit::now();
        $os    = $platformParser->parse($useragent);
        $took  = CpuTimeLimit::now() - $start;

        self::assertSame($expected, $os);

        self::assertLessThan(
            $limit,
            $took,
            sprintf('parsing took %.3f s of CPU time, limit %.3f s', $took, $limit),
        );
    }

    /**
     * @return array<string, array{string, Os}>
     *
     * @throws void
     */
    public static function providerBacktrackingInputsWithoutJit(): array
    {
        return [
            'hmos' => ['x ' . str_repeat('hmos', 6000) . "\n", Os::unknown],
            // the long inputs are no longer than needed: every one of the ~200 patterns scans them once, which adds
            // up close to the limit without JIT
            'centos dashes' => ['x86' . str_repeat('-', 32000) . "\n", Os::unknown],
            'android digits' => [str_repeat('1', 48000) . "\n", Os::unknown],
            'android fban' => [str_repeat('fban/fb4a', 3556) . "\n", Os::unknown],
            'android go repeated' => [str_repeat('android 1;', 6554), Os::android],
            'fire os spaces' => ['andr' . str_repeat(' ', 32768) . "\0", Os::unknown],
        ];
    }
}
