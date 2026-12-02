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

namespace BrowserDetector\Parser\Header;

use BrowserDetector\Loader\MappingfileLoaderInterface;
use Override;
use Psr\Log\LoggerInterface;
use RuntimeException;
use UaNormalizer\Normalizer\Exception\Exception;
use UaNormalizer\Normalizer\NormalizerInterface;
use UaParser\DeviceCodeInterface;
use UaParser\DeviceParserInterface;

use function array_filter;
use function array_first;
use function array_key_exists;
use function array_key_first;
use function array_key_last;
use function array_map;
use function get_debug_type;
use function is_string;
use function mb_strtolower;
use function mb_trim;
use function preg_match;
use function print_r;
use function sprintf;
use function str_contains;

final readonly class UseragentDeviceCode implements DeviceCodeInterface
{
    use AutoUpdateDeviceDataTrait;

    // parts of the tizen device-code pattern in getDeviceCode(), which uses the devicecode body twice
    private const string TIZEN_PREFIX = 'mozilla\/[\d.]+ \(samsung; ';

    private const string TIZEN_MARKER = ' tizen\/[\d.]+ like android;';

    private const string TIZEN_DEVICECODE = '(?|(?P<devicecode>(?>[^);\/]+)).*' . self::TIZEN_MARKER
        . '|(?P<devicecode>(?>[^);\/][^);\/]*(?=' . self::TIZEN_MARKER . '))).*' . self::TIZEN_MARKER . ')';

    // devicecode bodies of the "samsung-" and "samsung ... syncml_dm client" patterns in getDeviceCode(), each used
    // twice there
    private const string SAMSUNG_DASH_MARKER = ' (?:opera|netfront|build|syncml)';

    private const string SAMSUNG_DASH_DEVICECODE = '(?|(?P<devicecode>(?>[^);\/]+)).*' . self::SAMSUNG_DASH_MARKER
        . '|(?P<devicecode>(?>[^);\/][^);\/]*(?=' . self::SAMSUNG_DASH_MARKER . '))).*' . self::SAMSUNG_DASH_MARKER
        . ')';

    private const string SYNCML_MARKER = ' syncml_dm client';

    private const string SYNCML_DEVICECODE = '(?|(?P<devicecode>(?>[^);\/]+)).*' . self::SYNCML_MARKER
        . '|(?P<devicecode>(?>[^);\/][^);\/]*(?=' . self::SYNCML_MARKER . '))).*' . self::SYNCML_MARKER . ')';

    /** @throws void */
    public function __construct(
        private DeviceParserInterface $deviceParser,
        private NormalizerInterface $normalizer,
        private MappingfileLoaderInterface $mappingFileParser,
        private LoggerInterface $logger,
        private bool $autoUpdate = false,
    ) {
        // nothing to do
    }

    /**
     * @throws void
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    #[Override]
    public function hasDeviceCode(string $value): bool
    {
        return true;
    }

    /**
     * @return non-empty-string|null
     *
     * @throws void
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength
     */
    #[Override]
    public function getDeviceCode(string $value): string | null
    {
        if (preg_match('/Android \d+; [A-Za-z0-9]{10}; U; [^;)]*\) AppleWebKit\/.+Chrome\//', $value)) {
            return 'unknown=general mobile phone';
        }

        try {
            $normalizedValue = $this->normalizer->normalize($value);
        } catch (Exception) {
            return null;
        }

        if ($normalizedValue === '' || $normalizedValue === null) {
            return null;
        }

        $matches = [];

        if (
            preg_match(
                '/^(?:WhatsApp|Messenger)\/[0-9.]+[ \/](?P<code>[ANWi])$/',
                $normalizedValue,
                $matches,
            )
            && array_key_exists('code', $matches)
        ) {
            return match ($matches['code']) {
                'W' => 'unknown=windows desktop',
                'i' => 'apple=general apple device',
                'N' => 'apple=macintosh',
                default => 'unknown=general mobile phone',
            };
        }

        $regexes = [
            '/^mozilla\/[\d.]+ \((?:andr[o0]id|tizen) [\d.]+(?:[^;]+)?(?:; arm(?:_64)?|; x86|; x64|; harmonyos|; mobile)?; (?P<devicecode>[^;\/]+)(?:(?:\/[^ ]+)? +(?:build|hmscore|release))[^)]+\)/i',
            '/^mozilla\/[\d.]+ \((?:andr[o0]id|tizen) [\d.]+(?:[^;]+)?(?:; arm(?:_64)?|; x86|; x64|; harmonyos|; mobile)?; (?P<devicecode>[^);\/]+)[^)]*\)/i',
            '/(?P<devicecode>pocketbook\/(?:6[23][1-9]|700))/i',
            '/^mozilla\/[\d.]+ \((?:smart-tv[;,] )?(?:linux|andr[o0]id)(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64)?[;,] (?:andr[o0]id|tizen)? ?[\d.]+(?:[^;,]+)?(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64|[;,] harmonyos|[;,] mobile)?[;,] (?P<devicecode>.+)(?:[;,\/][^ ]* +(?:build|hmscore|release))[^)]+\)/i',
            '/^mozilla\/[\d.]+ \((?:smart-tv[;,] )?(?:linux|andr[o0]id)(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64)?[;,] (?:andr[o0]id|tizen)? ?[\d.]+(?:[^;,]+)?(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64|[;,] harmonyos|[;,] mobile)?[;,] (?P<devicecode>[^;,\/]+)(?:(?:\/[^ ]+)? +(?:build|hmscore|release))[^)]+\)/i',
            '/^mozilla\/[\d.]+ \((?:smart-tv[;,] )?(?:linux|andr[o0]id)(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64)?[;,] (?:andr[o0]id|tizen)? ?[\d.]+(?:[^;,]+)?(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64|[;,] harmonyos|[;,] mobile)?[;,] (?P<devicecode>.*)\) applewebkit/i',
            '/^mozilla\/[\d.]+ \((?:smart-tv[;,] )?(?:linux|andr[o0]id)(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64)?[;,] (?:andr[o0]id|tizen)? ?[\d.]+(?:[^;,]+)?(?:[;,] arm(?:_64)?|[;,] x86|[;,] x64|[;,] harmonyos|[;,] mobile)?[;,] (?P<devicecode>[^);,\/]+)[^)]*\)/i',
            '/(?:androiddownloadmanager|mozilla|com\.[^\/]+|kodi|androidhttpclient|worksmobile|googletagmanager)\/[\d.]+ ?\(linux; (?:(?:andr[o0]id|tizen) [\d.]+(?:[^;]+)?;(?: harmonyos;)?) (?P<devicecode>.+)(?:[;\/] +(?:build|hmscore|release))[^)]+\)/i',
            '/(?:androiddownloadmanager|mozilla|com\.[^\/]+|kodi|androidhttpclient|worksmobile|googletagmanager)\/[\d.]+ ?\(linux; (?:(?:andr[o0]id|tizen) [\d.]+(?:[^;]+)?;(?: harmonyos;)?) (?P<devicecode>[^;\/]+)(?:;? +(?:build|hmscore|release))[^)]+\)/i',
            '/(?:androiddownloadmanager|mozilla|com\.[^\/]+|kodi|androidhttpclient|worksmobile|googletagmanager)\/[\d.]+ ?\(linux; (?:(?:andr[o0]id|tizen) [\d.]+(?:[^;]+)?;(?: harmonyos;)?) (?P<devicecode>[^);\/]+)[^)]*\)/i',
            '/(?:androiddownloadmanager|mozilla|com\.[^\/]+|kodi|androidhttpclient|worksmobile|googletagmanager)\/[\d.]+ ?\(linux; (?:(?:andr[o0]id|tizen);(?: harmonyos;)?) (?P<devicecode>[^;\/]+)(?:;? +(?:build|hmscore|release))[^)]+\)/i',
            '/(?:androiddownloadmanager|mozilla|com\.[^\/]+|kodi|androidhttpclient|worksmobile|googletagmanager)\/[\d.]+ ?\(linux; (?:(?:andr[o0]id|tizen);(?: harmonyos;)?) (?P<devicecode>[^);\/]+)[^)]*\)/i',
            '/dalvik\/[\d.]+ \(linux; andr[o0]id v?[\d.]+(?:[^;]+)?; (?P<devicecode>.*)(?:[);\/]?[^);\/]* +(?:build|hmscore|release|miui)[^)]+)\)/i',
            '/dalvik\/[\d.]+ \(linux; andr[o0]id v?[\d.]+(?:[^;]+)?; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]* +(?:build|hmscore|release|miui)[^)]+)\)/i',
            '/dalvik\/[\d.]+ \(linux; andr[o0]id v?[\d.]+(?:[^;]+)?; (?P<devicecode>.*)\) applewebkit/i',
            '/dalvik\/[\d.]+ \(linux; andr[o0]id v?[\d.]+(?:[^;]+)?; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]+)?\)/i',
            '/dalvik\/[\d.]+ \(linux; andr[o0]id v?[\d.]+\/viber [\d.]+ ; (?P<devicecode>[^);\/]+)[su]p1a/i',
            '/\(speedmode; proxy; android [\d.]+;(?P<devicecode>[^);\/]+)\)/i',
            '/ucweb\/[\d.]+ ?\((?:midp-2\.0|linux); opera mini\/[^;]+; (?P<devicecode>[^);\/]+)(?:(?:\/[^ ]+)? +(?:build|hmscore|release))[^)]+\)/i',
            '/ucweb\/[\d.]+ ?\((?:midp-2\.0|linux); opera mini\/[^;]+; (?P<devicecode>[^);\/]+)/i',
            '/ucweb\/[\d.]+ \((?:java; )?(?:midp-2\.0|linux); (?:adr [\d.]+; )(?P<devicecode>[^);\/]+)(?:[^)]+)?\)/i',
            '/ucweb\/[\d.]+ \(linux; android [\d.]+; (?P<devicecode>[^);\/]+)(?:[^)]+)?\)/i',
            '/ucweb\/[\d.]+ \((?:java; )?(?:midp-2\.0|linux); (?:[\d.]+; )?(?P<devicecode>[^);\/]+)(?:[^)]+)?\)/i',
            '/ucweb\/2.0 \(ios; (?:ipa?d os|iph os) [\d._]+; (?P<devicecode>[^);\/]+)(?:[^)]+)?\)/i',
            '/;fbdv\/(?P<devicecode>[^);\/]+);/i',
            '/slack\/[\d.]+ \((?P<devicecode>[^);\/]+)(?:;? (?:andr[o0]id|tizen) [\d.]+)(?:[^)]+)?\)/i',
            '/instagram [\d.]+ android \([\d.]+\/[\d.]+; \d+dpi; \d+x\d+; (?P<devicecode>[a-z\/]+; [^);\/]+);/i',
            '/instagram [\d.]+ android \([\d.]+\/[\d.]+; \d+dpi; \d+x\d+; [a-z\/]+; (?P<devicecode>[^);\/]+);/i',
            '/instagram [\d.]+ \((?P<devicecode>[^);\/]+); ios/i',
            '/icq_android\/[\d.]+ \(android; \d+; [\d.]+; [^;]+; (?P<devicecode>[^);\/]+)/i',
            '/gg-android\/[\d.]+ \(os;android;\d+\) \([^);\/]+;[^);\/]+;(?P<devicecode>[^);\/]+);[\d.]+/i',
            '/imoandroid\/[\d.]+; (?:\d+; )?rel; (?P<devicecode>[^);\/]+)/i',
            '/tivimate\/[\d.]+ \((?P<devicecode>[^);\/]+);/i',
            '/; model: (?P<devicecode>[^);\/]+)\)/i',
            '/(lbc|heart)\/[\d.]+ andr[o0]id [\d.]+\/(?P<devicecode>[^);\/]+)/i',
            '/mozilla\/[\d.]+ \(mobile; (?P<devicecode>[^;]+)(?:;android)?; rv:[^)]+\) gecko\/[\d.]+ firefox\/[\d.]+ kaios\/[\d.]+/i',
            '/mozilla\/[\d.]+ \(mobile; (?P<devicecode>[^;]+)(?:;android)?; rv:[^)]+\) gecko\/[\d.]+ firefox\/[\d.]+/i',
            '/virgin radio\/[\d.]+ \/ \(linux; andr[o0]id [\d.]+\) exoplayerlib\/[\d.]+ \/ samsung \((?P<devicecode>[^)]+)\)/i',
            '/pugpigbolt [\d.]+ \([^);\/,]+, (android|ios) [\d.]+\) on phone \(model (?P<devicecode>[^)]+)\)/i',
            '/nrc audio\/[\d.]+ \(nl\.nrc\.audio; build:[\d.]+; andr[o0]id [\d.]+; sdk:[\d.]+; manufacturer:[^;]+; model: (?P<devicecode>[^)]+)\) okhttp\/[\d.]+/i',
            '/luminary\/[\d.]+ \(andr[o0]id [\d.]+; (?P<devicecode>[^);\/]+); /i',
            '/emaudioplayer [\d.]+ \([\d.]+\) \/ andr[o0]id [\d.]+ \/ (?P<devicecode>[^);\/]+)/i',
            '/andr[o0]id [\d.]+(?:[^;]+)?; (?P<devicecode>[^);\/]+)\) applewebkit/i',
            '/classic fm\/[\d.]+ andr[o0]id [\d.]+\/(?P<devicecode>[^);\/]+)/i',
            '/mozilla\/[\d.]+ \([\d.]+mb; [\d.]+x[\d.]+; [\d.]+x[\d.]+; [\d.]+x[\d.]+; (?P<devicecode>[^);\/]+); [\d.]+\) applewebkit/i',
            '/kodi\/[\d\.a-ehlprt\-]+ \(linux; andr[o0]id [\d.]+; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]* +(?:build|hmscore|release|miui)[^)]+)\)/i',
            '/kodi\/[\d\.a-ehlprt\-]+ \(linux; andr[o0]id [\d.]+; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]*)\)/i',
            '/androidhttpclient \(linux; (?:(?:andr[o0]id|tizen) [\d.]+;(?: harmonyos;)?) (?P<devicecode>[^);\/]+)(?:;? +(?:build|hmscore|release))[^)]+\)/i',
            '/androidhttpclient \(linux; (?:(?:andr[o0]id|tizen) [\d.]+;(?: harmonyos;)?) (?P<devicecode>[^);\/]+)(?:;?)[^)]+\)/i',
            '/com\.huawei\.hmos\.browser \([^;]+;openharmony-[\d.]+;(?P<devicecode>[^)]+)\)/i',
            '/roku dynamic menu\/[\d.]+ \(roku [\d.]+; (?P<devicecode>[^;]+); build\/[\d.]+\)/i',
            '/roku dynamic menu\/[\d.]+ \(roku [\d.]+; (?P<devicecode>[^;]+)\)/i',
            '/snapchat\/[\d.]+ \((?P<devicecode>[^;]+); andr[o0]id [\d.]+#/i',
            '/samsung-(?P<devicecode>[^();\/]+) opera\/[\d.]+ \(j2me\/midp; opera mini/i',
            // only start at the beginning of a run, where the leftmost match always started; trying every position
            // inside the run was quadratic (CWE-1333)
            '/(?<![^();\/])(?P<devicecode>[^();\/]+) opera\/[\d.]+ \(j2me\/midp; opera mini/i',
            // Do not simplify the following patterns back to "(?P<devicecode>[^);\/]+)(?:.*)? X": the overlapping
            // quantifiers backtrack quadratically and hit the PCRE backtrack limit on long input (CWE-1333).
            // Same capture in two linear branches: the whole run if X follows it, else the run up to the last X
            // inside it (a plain character backtrack, which does not count against the limit).
            // The prefix is also restricted to where it can give the leftmost match, as every "samsung-" rescanned
            // the rest of the input (CWE-1333, quadratic without JIT). A later "samsung-" in the same [^);\/] run
            // only matches if the first one does, and on a line the first prefix with a run that ends on that line
            // covers every later prefix on the line except one whose run spans a line break. So the first branch
            // takes that one prefix per line, the second only the first prefix of a run that spans a line break.
            // Same matches and captures as before.
            '/(?|^(?>.*?samsung-(?=[^);\/]))(?=[^);\/\n]*+(?!\n))' . self::SAMSUNG_DASH_DEVICECODE
                . '|(?:\A|(?<=[);\/]))(?>[^);\/]*?samsung-)(?=[^);\/\n]*\n)' . self::SAMSUNG_DASH_DEVICECODE . ')/im',
            '/samsung-(?P<devicecode>[^);\/]+)(?:.*)?$/i',
            '/softbank\/[\d.]+\/(?P<devicecode>[^\/]+)\//i',
            '/mozilla\/[\d.]+ \(linux; os [\d.]+; (?P<devicecode>[^;\/]+) user\/(?:[^)]+)?\)/i',
            '/xbmc\/[\d\.a-ehlprt\-]+ \(linux; andr[o0]id [\d.]+; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]* +(?:build|hmscore|release|miui)[^)]+)\)/i',
            '/xbmc\/[\d\.a-ehlprt\-]+ \(linux; andr[o0]id [\d.]+; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]*)\)/i',
            '/mozilla\/[\d.]+ \(jig browser(?: web;|9i?| core)?(?: [\d.]+)?; (?P<devicecode>[^);]+)/i',
            '/^amazon;(?P<devicecode>[^);\/]+);/i',
            '/^smarttv_(?P<devicecode>[^);\/_]+)_build/i',
            // two-branch form, see the CWE-1333 note on the "samsung-" pattern above
            '/^(?|(?P<devicecode>(?>[^);\/]+)).* build\/|(?P<devicecode>(?>[^);\/][^);\/]*(?= build\/))).* build\/)/i',
            '/mozilla\/[\d.]+ \(qtembedded; linux; c\) applewebkit\/[\d.]+ \(khtml, like gecko\) (?P<devicecode>[^);\/]+) stbapp ver:/i',
            '/com\.amazon\.sics\/[\d.]+ \((?P<devicecode>[^;]+); android [\d.]+;/i',
            '/bookshelf-android\/[\d.]+ \(android os\/[\d.]+; (?P<devicecode>[^);\/]+)\)/i',
            // two-branch form, see the CWE-1333 note on the "samsung-" pattern above
            '/portalmmm\/[\d.]+ (?|(?P<devicecode>(?>[^);\/]+)).*\(|(?P<devicecode>(?>[^);\/][^);\/]*(?=\())).*\()/i',
            '/^0?(?P<devicecode>[^);\/]+)\/huawei\/[\d.]+\//i',
            '/huawei\/[\d.]+\/0?(?P<devicecode>[^);\/]+)\//i',
            // two-branch form and restricted prefix positions, see the CWE-1333 notes on the "samsung-" pattern above
            '/(?|^(?>.*?samsung (?=[^);\/]))(?=[^);\/\n]*+(?!\n))' . self::SYNCML_DEVICECODE
                . '|(?:\A|(?<=[);\/]))(?>[^);\/]*?samsung )(?=[^);\/\n]*\n)' . self::SYNCML_DEVICECODE . ')/im',
            // two-branch form for the devicecode (see the "samsung-" note above), plus: every "mozilla/... (samsung; "
            // rescanned the rest of the line for " tizen/... like android;" (CWE-1333). On a line, the first such
            // prefix with a non-empty run is the leftmost match if there is any, so it is taken once per line (outer
            // first branch); a prefix whose run spans a line break, the only other case that can match, is tried
            // on its own (outer second branch). Same matches and captures as before.
            '/(?|^(?>.*?' . self::TIZEN_PREFIX . '(?=[^);\/]))' . self::TIZEN_DEVICECODE
                . '|' . self::TIZEN_PREFIX . '(?=[^);\/\n]*\n)' . self::TIZEN_DEVICECODE . ')/im',
            '/goeuroandroid\/[\d.]+ \((?P<devicecode>[^);\/]+); android [\d.]+; okhttp\/[\d.]+\) webview/i',
            '/bitwarden_mobile\/[\d.]+ \(android [\d.]+; sdk [\d.]+; model (?P<devicecode>[^);\/]+)/i',
            '/amazon (?P<devicecode>[^);\/]+) kepler\/[\d.]+/i',
            '/kepler\/[\d.]+ \(linux; (?P<devicecode>[^);\/]+)\)/i',
            '/mozilla\/[\d.]+ \(linux; kepler [\d.]+; (?P<devicecode>[^);\/]+) user\/[\d.]+; wv\)/i',
            '/(?:navermailapp|iheartradio|latina|chatgpt)\/[\d.]+ \(android [\d.]+; (?P<devicecode>[^);\/]+)\)/i',
            '/hulu\/[\d.]+ \(fire os [\d.]+ \([^)]+\);[^;]+; (?P<devicecode>[^);\/]+); build/i',
            // only start at the beginning of a run, like the j2me opera pattern above: trying every position inside
            // the run was quadratic (CWE-1333)
            '/(?<![^();\/])(?P<devicecode>[^();\/]+)\(android\/[\d.]+\) aliapp\(aliexpress\/[\d.]+\)/i',
            '/gm-android\/[\d.]+ \([\d.]+; m:(?P<devicecode>[^();\/]+); o:[\d.]+; d:/i',
            '/mozilla\/[\d.]+ \(cloud phone [\d.]+; (?P<devicecode>[^();\/]+);/i',
            '/device model: (?P<devicecode>[^);\/]+) firmware version:/i',
            '/\(lge[;,] (?P<devicecode>[^;,]+)[;,]/i',
            '/^mqqbrowser\/[\d.]+ \(linux; [\d.]+; (?P<devicecode>[^)]+)\)$/i',
            '/^onebrowser\/[\d.]+ \((?P<devicecode>[^)]+)\)$/i',
            '/mozilla\/[\d.]+ \(linux; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]*)\)/i',
            '/mozilla\/[\d.]+ \(compatible; msie [\d.]+; windows phone(?: os)? [\d.]+; trident\/[\d.]+; iemobile\/[\d.]+; alcatel; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]*)\)/i',
            '/mozilla\/[\d.]+ \(java; (?P<devicecode>[^);\/]+)(?:[);\/]?[^);\/]*)\)/i',
            '/mozilla\/[\d.]+ \(linux; ?[\d.]+; ?(?P<devicecode>[^;\/]+)(?:[^)]+)?\)? applewebkit/i',
            '/^(?P<devicecode>.*)[ \/]mozilla\/[\d.]+ \(/i',
            '/dv\((?P<devicecode>[^);\/]+)(?:;? +(?:build|hmscore|release|miui)?[^)]+)?\);/',
            '/hw\/(?P<devicecode>.*)$/i',
            '/ (?P<devicecode>crkey)\//i',
            '/iemobile\/[\d.]+(?:; arm; touch(?:; rv:[\d.]+)?)?; (?P<devicecode>[a-z]+; ?[^);\/]+)/i',
            '/iemobile\/[\d.]+\) (?P<devicecode>[a-z]+; ?[^);\/]+)/i',
            '/^(?P<devicecode>.+)\/[\d.]+ up\.link\//i',
            '/^(?P<devicecode>.+) up\.link\//i',
            '/^(?P<devicecode>.+)[_;\/]/i',
            // should be the last entry in the list
            '/^(?P<devicecode>.+)$/i',
        ];

        $filtered = array_filter(
            $regexes,
            static fn (string $regex): bool => (bool) preg_match($regex, $normalizedValue),
        );

        $finds = array_map(
            static function (string $regex) use ($normalizedValue): string {
                $matches = [];

                preg_match($regex, $normalizedValue, $matches);

                return ($matches['devicecode'] ?? '')
                        |> mb_strtolower(...)
                        |> mb_trim(...);
            },
            $filtered,
        );

        // if ($value === 'Mozilla/5.0 (Linux; Tizen 2.2.1.3; SM-R750) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/34.0.1847.76 efl-webengine/0.1.1.1 Mobile Safari/537.36') {
        //     var_dump($normalizedValue, $filtered, $finds);
        // }

        try {
            $this->mappingFileParser->init();
        } catch (RuntimeException) {
            return null;
        }

        $results = array_map(
            $this->mappingFileParser->getItem(...),
            $finds,
        );

        $results2 = array_filter(
            $results,
            is_string(...),
        );

        $code   = array_first($results2);
        $xcode  = array_key_first($results2);
        $xcode2 = array_key_first($finds);

        if (is_string($code)) {
            if (
                $this->autoUpdate
                && $xcode !== null
                && array_key_exists($xcode, $finds)
                && $finds[$xcode] !== null
            ) {
                $this->saveToMappingJson($finds[$xcode], $code);
            }

            return $code;
        }

        $matches = [];

        if (
            preg_match(
                '/dv\((?P<devicecode>[^);\/]+)(?:;? +(?:build|hmscore|release|miui)?[^)]+)?\);/',
                $normalizedValue,
                $matches,
            )
        ) {
            $find = $matches['devicecode']
                    |> mb_strtolower(...)
                    |> mb_trim(...);
            $code = $this->mappingFileParser->getItem($find);

            if (is_string($code)) {
                if ($this->autoUpdate) {
                    $this->saveToMappingJson($find, $code);
                }

                return $code;
            }

            $code = $this->deviceParser->parse($matches['devicecode']);

            if ($code !== '') {
                if ($this->autoUpdate) {
                    $this->saveToMappingJson($find, $code);
                }

                return $code;
            }
        }

        $code = $this->deviceParser->parse($normalizedValue);

        if ($code === '') {
            return null;
        }

        if ($this->autoUpdate && !str_contains($code, 'unknown') && !str_contains($code, 'general ')) {
            if ($xcode !== null && array_key_exists($xcode, $finds) && $finds[$xcode] !== null) {
                $this->saveToMappingJson($finds[$xcode], $code);
            } elseif (
                $xcode2 !== null
                && $xcode2 !== array_key_last($finds)
                && array_key_exists($xcode2, $finds)
                && $finds[$xcode2] !== null
            ) {
                $this->saveToMappingJson($finds[$xcode2], $code);
            } elseif ($xcode !== null) {
                $this->logger->debug(
                    sprintf(
                        "\n<warning>matching regex not found for useragent %s</warning>,\nbest match: %s [%s]\nfound regexes: %s,\nfound results: %s,\ncode from parsing: %s",
                        $normalizedValue,
                        $xcode,
                        get_debug_type($xcode),
                        print_r($finds, return: true),
                        print_r($results, return: true),
                        $code,
                    ),
                );
            } else {
                $this->logger->debug(
                    sprintf(
                        "\n<error>no regex did match before for useragent %s</error>,\nfound regexes: %s,\nfound results: %s,\ncode from parsing: %s",
                        $normalizedValue,
                        print_r($finds, return: true),
                        print_r($results, return: true),
                        $code,
                    ),
                );
            }
        }

        return $code;
    }
}
