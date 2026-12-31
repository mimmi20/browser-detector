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

use BrowserDetector\Data\Engine;
use BrowserDetector\Data\Os;
use BrowserDetector\Parser\Header\SecChUaClientCode;
use BrowserDetector\Parser\Header\SecChUaClientVersion;
use BrowserDetector\Parser\Header\SecChUaEngineCode;
use BrowserDetector\Parser\Header\SecChUaEngineVersion;
use BrowserDetector\Parser\Header\SetVersionTrait;
use BrowserDetector\Parser\Header\SortTrait;
use BrowserDetector\Version\ForcedNullVersion;
use BrowserDetector\Version\NullVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use UaArchitecture\Architecture;
use UaBits\Bits;
use UaRequest\Exception\NotFoundException;
use UaRequest\Header\ClientHeader;
use UnexpectedValueException;

use function in_array;
use function sprintf;

#[CoversClass(className: SecChUaClientCode::class)]
#[CoversClass(className: SecChUaClientVersion::class)]
#[CoversClass(className: SecChUaEngineCode::class)]
#[CoversClass(className: SecChUaEngineVersion::class)]
#[CoversTrait(traitName: SetVersionTrait::class)]
#[CoversTrait(traitName: SortTrait::class)]
final class SecChUaTest extends TestCase
{
    /**
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws UnexpectedValueException
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength
     */
    #[DataProvider(methodName: 'providerUa')]
    public function testData(
        string $ua,
        bool $hasClientCode,
        string | null $clientCode,
        bool $hasClientVersion,
        string | null $clientVersion,
        bool $hasEngineInfo,
        Engine $engine,
        bool $hasEngineVersion,
        string | null $engineVersion,
    ): void {
        $clientHeader = new ClientHeader(
            value: $ua,
            clientCode: new SecChUaClientCode(),
            clientVersion: new SecChUaClientVersion(),
            engineCode: new SecChUaEngineCode(),
            engineVersion: new SecChUaEngineVersion(),
        );

        self::assertSame($ua, $clientHeader->getValue(), sprintf('value mismatch for ua "%s"', $ua));
        self::assertSame(
            $ua,
            $clientHeader->getNormalizedValue(),
            sprintf('value mismatch for ua "%s"', $ua),
        );
        self::assertFalse(
            $clientHeader->hasDeviceArchitecture(),
            sprintf('device arch info mismatch for ua "%s"', $ua),
        );
        self::assertSame(
            Architecture::unknown,
            $clientHeader->getDeviceArchitecture(),
            sprintf('device arch info mismatch for ua "%s"', $ua),
        );
        self::assertFalse(
            $clientHeader->hasDeviceBitness(),
            sprintf('device bits info mismatch for ua "%s"', $ua),
        );
        self::assertSame(
            Bits::unknown,
            $clientHeader->getDeviceBitness(),
            sprintf('device bits info mismatch for ua "%s"', $ua),
        );
        self::assertFalse(
            $clientHeader->hasDeviceIsMobile(),
            sprintf('device mobile info mismatch for ua "%s"', $ua),
        );
        self::assertNull(
            $clientHeader->getDeviceIsMobile(),
            sprintf('device mobile info mismatch for ua "%s"', $ua),
        );
        self::assertFalse(
            $clientHeader->hasDeviceCode(),
            sprintf('device code info mismatch for ua "%s"', $ua),
        );
        self::assertNull(
            $clientHeader->getDeviceCode(),
            sprintf('device code info mismatch for ua "%s"', $ua),
        );
        self::assertSame(
            $hasClientCode,
            $clientHeader->hasClientCode(),
            sprintf('browser code info mismatch for ua "%s"', $ua),
        );
        self::assertSame(
            $clientCode,
            $clientHeader->getClientCode(),
            sprintf('browser code info mismatch for ua "%s"', $ua),
        );
        self::assertSame(
            $hasClientVersion,
            $clientHeader->hasClientVersion(),
            sprintf('browser version info mismatch for ua "%s"', $ua),
        );

        if ($clientVersion === null) {
            self::assertInstanceOf(
                ForcedNullVersion::class,
                $clientHeader->getClientVersion(),
                sprintf('browser version info mismatch for ua "%s"', $ua),
            );
        } else {
            self::assertSame(
                $clientVersion,
                $clientHeader->getClientVersion()->getVersion(),
                sprintf('browser version info mismatch for ua "%s"', $ua),
            );
        }

        self::assertFalse(
            $clientHeader->hasPlatformCode(),
            sprintf('platform code info mismatch for ua "%s"', $ua),
        );

        try {
            $clientHeader->getPlatformCode();

            self::fail('Exception expected');
        } catch (NotFoundException) {
            // do nothing
        }

        self::assertFalse(
            $clientHeader->hasPlatformVersion(),
            sprintf('platform version info mismatch for ua "%s"', $ua),
        );

        self::assertInstanceOf(
            NullVersion::class,
            $clientHeader->getPlatformVersionWithOs(Os::unknown),
            sprintf('platform version info mismatch for ua "%s"', $ua),
        );

        self::assertSame(
            $hasEngineInfo,
            $clientHeader->hasEngineCode(),
            sprintf('engine code info mismatch for ua "%s"', $ua),
        );

        self::assertSame(
            $engine,
            $clientHeader->getEngineCode(),
            sprintf('engine code info mismatch for ua "%s"', $ua),
        );

        self::assertSame(
            $hasEngineVersion,
            $clientHeader->hasEngineVersion(),
            sprintf('engine version info mismatch for ua "%s"', $ua),
        );

        if ($engineVersion === null) {
            if (in_array($clientCode, ['wave-browser', 'total-browser'], strict: true)) {
                self::assertInstanceOf(
                    NullVersion::class,
                    $clientHeader->getEngineVersionWithEngine(Engine::unknown),
                    sprintf('engine version info mismatch for ua "%s"', $ua),
                );
            } else {
                self::assertInstanceOf(
                    ForcedNullVersion::class,
                    $clientHeader->getEngineVersionWithEngine(Engine::unknown),
                    sprintf('engine version info mismatch for ua "%s"', $ua),
                );
            }
        } else {
            self::assertSame(
                $engineVersion,
                $clientHeader->getEngineVersionWithEngine(Engine::unknown)->getVersion(),
                sprintf('engine version info mismatch for ua "%s"', $ua),
            );
        }
    }

    /**
     * @return list<list<bool|Engine::blink|Engine::unknown|Engine::webkit|string|null>>
     *
     * @throws void
     */
    public static function providerUa(): array
    {
        return [
            ['" Not A;Brand";v="99", "Chromium";v="99", "Google Chrome";v="99"', true, 'chrome', true, '99.0.0', true, Engine::blink, true, '99.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="101"', true, 'chromium', true, '101.0.0', true, Engine::blink, true, '101.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="102", "Microsoft Edge";v="102"', true, 'edge', true, '102.0.0', true, Engine::blink, true, '102.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="101", "Opera";v="101"', true, 'opera', true, '101.0.0', true, Engine::blink, true, '101.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="100", "Yandex";v="22"', true, 'yabrowser', true, '22.0.0', true, Engine::blink, true, '100.0.0'],
            ['""', false, null, false, null, false, Engine::unknown, false, null],
            ['";Not A Brand";v="99", "Opera";v="80", "OperaMobile";v="66", "Chromium";v="94"', true, 'opera-mobile', true, '66.0.0', true, Engine::blink, true, '94.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="100", "Atom";v="22"', true, 'atom', true, '22.0.0', true, Engine::blink, true, '100.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="99", "HuaweiBrowser";v="99"', true, 'huawei-browser', true, '99.0.0', true, Engine::blink, true, '99.0.0'],
            ['"Chromium";v="108", "Opera GX";v="94", "Not)A;Brand";v="99"', true, 'opera-gx', true, '94.0.0', true, Engine::blink, true, '108.0.0'],
            ['"Chromium";v="110", "Not A(Brand";v="24", "Avast Secure Browser";v="110"', true, 'avast-secure-browser', true, '110.0.0', true, Engine::blink, true, '110.0.0'],
            ['"Avast Secure Browser";v="110", "Chromium";v="110", "Not A(Brand";v="24"', true, 'avast-secure-browser', true, '110.0.0', true, Engine::blink, true, '110.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="100", "CCleaner Browser";v="100"', true, 'ccleaner-browser', true, '100.0.0', true, Engine::blink, true, '100.0.0'],
            ['"CCleaner Browser";v="100", " Not A;Brand";v="99", "Chromium";v="100"', true, 'ccleaner-browser', true, '100.0.0', true, Engine::blink, true, '100.0.0'],
            ['"AvastSecureBrowser";v="6.6.0", " Not A;Brand";v="99.0.0.0", "Chromium";v="98.0.4758.101"', true, 'avast-secure-browser', true, '6.6.0', true, Engine::blink, true, '98.0.4758.101'],
            ['"WaveBrowser";v="112", "WaveBrowser";v="112", "Not:A-Brand";v="99"', true, 'wave-browser', true, '112.0.0', true, Engine::blink, true, '112.0.0'],
            ['"Opera";v="86", ";Not A Brand";v="99", "Chromium";v="100", "OperaMobile";v="69"', true, 'opera-mobile', true, '69.0.0', true, Engine::blink, true, '100.0.0'],
            ['"Chromium";v="124", "Android WebView";v="124", "Not-A.Brand";v="99"', true, 'android webview', true, '124.0.0', true, Engine::blink, true, '124.0.0'],
            ['"Android WebView";v="124", "Chromium";v="124", "Not-A.Brand";v="99"', true, 'android webview', true, '124.0.0', true, Engine::blink, true, '124.0.0'],
            ['"Chromium";v="130", "Brave";v="130", "Not?A_Brand";v="99"', true, 'brave', true, '130.0.0', true, Engine::blink, true, '130.0.0'],
            ['"Brave";v="130", "Chromium";v="130", "Not?A_Brand";v="99"', true, 'brave', true, '130.0.0', true, Engine::blink, true, '130.0.0'],
            ['"DuckDuckGo";v="119", "Chromium";v="119", "Not?A_Brand";v="24"', true, 'duckduck-app', true, '119.0.0', true, Engine::blink, true, '119.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "Android WebView";v="126"', true, 'android webview', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="99", "Samsung Internet";v="23.0", "Chromium";v="115"', true, 'samsungbrowser', true, '23.0.0', true, Engine::blink, true, '115.0.0'],
            ['"Not/A)Brand";v="99.0.0.0", "Norton Secure Browser";v="115.0.21984.175", "Chromium";v="115.0.21984.175"', true, 'norton-secure-browser', true, '115.0.21984.175', true, Engine::blink, true, '115.0.21984.175'],
            ['"Microsoft Edge";v="111", "Not(A:Brand";v="8", "Chromium";v="111", "Microsoft Edge WebView2";v="111"', true, 'edge-webview', true, '111.0.0', true, Engine::blink, true, '111.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "HeadlessChrome";v="126"', true, 'headless-chrome', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "YaBrowser";v="24.7", "Yowser";v="2.5"', true, 'yowser', true, '2.5.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "Norton Private Browser";v="126"', true, 'norton-secure-browser', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "Vivaldi";v="6.8"', true, 'vivaldi', true, '6.8.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "AVG Secure Browser";v="126"', true, 'avg-secure-browser', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"AVG Secure Browser";v="126", "Not/A)Brand";v="8", "Chromium";v="126"', true, 'avg-secure-browser', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "YaBrowser";v="24.7"', true, 'yabrowser', true, '24.7.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8", "Chromium";v="126", "Android WebView";v="126"', true, 'android webview', true, '126.0.0', true, Engine::blink, true, '126.0.0'],
            ['"Not/A)Brand";v="8"', false, null, false, null, false, Engine::unknown, false, null],
            ['"Chromium";v="106", "Brave Browser";v="106", "Not;A=Brand";v="99"', true, 'brave', true, '106.0.0', true, Engine::blink, true, '106.0.0'],
            ['"Brave Browser";v="106", "Chromium";v="106", "Not;A=Brand";v="99"', true, 'brave', true, '106.0.0', true, Engine::blink, true, '106.0.0'],
            ['https://www.crazyfuturetech.com/', false, null, false, null, false, Engine::unknown, false, null],
            ['"Not.A/Brand";v="8", "Chromium";v="114", "Avira Secure Browser";v="114"', true, 'avira-secure-browser', true, '114.0.0', true, Engine::blink, true, '114.0.0'],
            ['"Avira Secure Browser";v="114", "Not.A/Brand";v="8", "Chromium";v="114"', true, 'avira-secure-browser', true, '114.0.0', true, Engine::blink, true, '114.0.0'],
            ['"Chromium";v="96", " Not A;Brand";v="99", "Whale";v="2"', true, 'whale browser', true, '2.0.0', true, Engine::blink, true, '96.0.0'],
            ['"Not_A Brand";v="8", "Chromium";v="120", "Oculus Browser";v="31"', true, 'oculus-browser', true, '31.0.0', true, Engine::blink, true, '120.0.0'],
            ['" Not;A Brand";v="99", "CocCoc";v="97", "Chromium";v="97"', true, 'coc_coc_browser', true, '97.0.0', true, Engine::blink, true, '97.0.0'],
            ['" Not A;Brand";v="99.0.0.0", "Chromium";v="99.0.4844.16", "Opera Crypto";v="99.0.4844.16"', true, 'opera-crypto', true, '99.0.4844.16', true, Engine::blink, true, '99.0.4844.16'],
            ['" Not A;Brand";v="99.0.0.0", "Chromium";v="98.0.4758.109", "Gener8";v="98.0.4758.109"', true, 'gener8-browser', true, '98.0.4758.109', true, Engine::blink, true, '98.0.4758.109'],
            ['"Not.A/Brand";v="8", "Chromium";v="94", "CrowBrowser";v="94"', true, 'crow-browser', true, '94.0.0', true, Engine::blink, true, '94.0.0'],
            ['"Not_A Brand";v="8", "Chromium";v="120", "Vewd Core";v="4.24"', true, 'vewd-core', true, '4.24.0', true, Engine::blink, true, '120.0.0'],
            ['"Not_A Brand";v="8", "Chromium";v="120", "Microsoft Edge";v="120", "Edge Side Panel";v="120"', true, 'edge-side-panel', true, '120.0.0', true, Engine::blink, true, '120.0.0'],
            ['"Not_A Brand";v="8", "Edge Side Panel";v="120", "Chromium";v="120", "Microsoft Edge";v="120"', true, 'edge-side-panel', true, '120.0.0', true, Engine::blink, true, '120.0.0'],
            ['"Not)A;Brand";v="99", "HeadlessEdg";v="127", "Chromium";v="127"', true, 'headless-edge', true, '127.0.0', true, Engine::blink, true, '127.0.0'],
            ['"Chromium";v="118", "Wavebox";v="118", "Not=A?Brand";v="99"', true, 'wavebox-browser', true, '118.0.0', true, Engine::blink, true, '118.0.0'],
            ['"Not)A;Brand";v="24", "Total Browser";v="116"', true, 'total-browser', true, '116.0.0', true, Engine::blink, true, '116.0.0'],
            ['"Version"; v="14.1.2", "Safari"; v="605.1.15", "Chromium"; v="Not A;Brand", "Not;A Brand"; v="99"', true, 'safari', true, '14.1.2', true, Engine::webkit, true, '605.1.15'],
            ['"Opera Air";v="121", "Chromium";v="137", "Not/A)Brand";v="24"', true, 'opera-air', true, '121.0.0', true, Engine::blink, true, '137.0.0'],
            ['"Opera Mini Android";v="95", "Chromium";v="137", "Not/A)Brand";v="24"', true, 'opera-mini', true, '95.0.0', true, Engine::blink, true, '137.0.0'],
            ['"Chromium";v="142", "Island";v="142", "Not_A Brand";v="99"', true, 'the-enterprise-browser', true, '142.0.0', true, Engine::blink, true, '142.0.0'],
            ['"Opera Mini Android";v="95", "Chromium";v="140", "Not=A?Brand";v="24", "Android WebView";v="140"', true, 'opera-mini', true, '95.0.0', true, Engine::blink, true, '140.0.0'],
            ['"XiaoMiBrowser";v="135", "Not-A.Brand";v="8", "Chromium";v="135"', true, 'miui-browser', true, '135.0.0', true, Engine::blink, true, '135.0.0'],
            ['"Chromium";v="142", "Auch deine Seite kann ich nicht mehr ernst nehmen.";v="2024.02", "Not_A Brand";v="99"', true, 'chromium', true, '142.0.0', true, Engine::blink, true, '142.0.0'],
            ['"Chromium";v="148", "Copilot";v="148", "Not/A)Brand";v="99"', true, 'microsoft-copilot', true, '148.0.0', true, Engine::blink, true, '148.0.0'],
            ['" Not;A Brand";v="99", "Viasat Browser";v="91", "Chromium";v="91"', true, 'viasat-browser', true, '91.0.0', true, Engine::blink, true, '91.0.0'],
            ['" Not A;Brand";v="99", "Chromium";v="98", "Sidekick";v="98"', true, 'sidekick', true, '98.0.0', true, Engine::blink, true, '98.0.0'],
            ['"AT";v="1.0.0", "Chromium";v="113", "Not-A.Brand";v="24"', true, 'avg-secure-browser', true, '1.0.0', true, Engine::blink, true, '113.0.0'],
            ['"Chromium";v="122", "Not(A:Brand";v="24", "Catsxp";v="122"', true, 'catsxp', true, '122.0.0', true, Engine::blink, true, '122.0.0'],
            ['"Pluma";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'pluma-browser', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Spark";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'baidu-spark', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Veera";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'veera', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Cromite";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'cromite', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Mises";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'mises-browser', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Herond";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'herond-browser', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Quetta";v="119.0.0.0", "Chromium";v="119.0.0.0", "Not?A_Brand";v="24.0.0.0"', true, 'quetta-browser', true, '119.0.0.0', true, Engine::blink, true, '119.0.0.0'],
            ['"Not)A;Brand";v="8.0.0.0", "Chromium";v="138.0.7208.0", "Ace";v="138.0.7208.0"', true, 'ace-browser', true, '138.0.7208.0', true, Engine::blink, true, '138.0.7208.0'],
            ['"Chromium";v="140.0.7339.2657", "Not=A?Brand";v="24.0.0.0", "Ray";v="140.0.7339.2657"', true, 'ray-browser', true, '140.0.7339.2657', true, Engine::blink, true, '140.0.7339.2657'],
            ['"Blazer";v="3", "Chromium";v="140", "Blazer";v="140", "Not=A?Brand";v="24"', true, 'blazer', true, '140.0.0', true, Engine::blink, true, '140.0.0'],
            ['"Lemur";v="3", "Chromium";v="140", "Not=A?Brand";v="24"', true, 'lemur', true, '3.0.0', true, Engine::blink, true, '140.0.0'],
            ['"Chromium";v="116.0.5845.96", "Not)A;Brand";v="24.0.0.0", "Hola";v="116.0.5845.96"', true, 'hola', true, '116.0.5845.96', true, Engine::blink, true, '116.0.5845.96'],
            ['"Chromium";v="116.0.5845.96", "Not)A;Brand";v="24.0.0.0", "power";v="116.0.5845.96"', true, 'power', true, '116.0.5845.96', true, Engine::blink, true, '116.0.5845.96'],
            ['"Not.A/Brand";v="99", "PrivateBrowsing";v="136"', true, 'private-browsing', true, '136.0.0', true, Engine::blink, true, '136.0.0'],
            ['"Lightpanda";v="1"', true, 'lightpanda', true, '1.0.0', true, Engine::blink, false, null],
            ['"Not/A)Brand";v="99.0.0.0", "Google Chrome";v="132.0.6834.210", "Chromium";v="132.0.6834.210", "Puffin";v="132.0.8.80800"', true, 'puffin-cloud-browser', true, '132.0.8.80800', true, Engine::blink, true, '132.0.6834.210'],
            ['"Samsung Browser";v="30.0", "Chromium";v="143", "Not A(Brand";v="24"', true, 'samsungbrowser', true, '30.0.0', true, Engine::blink, true, '143.0.0'],
            ['"Chromium";v="151", "Not)A;Brand";v="24", "Reflectionbot";v="1"', true, 'reflection-bot', true, '1.0.0', true, Engine::blink, true, '151.0.0'],
            ['"Chromium";v="154", "CCleaner Browser";v="154", "Not A(Brand";v="99"', true, 'ccleaner-browser', true, '154.0.0', true, Engine::blink, true, '154.0.0'],
            ['"Miui Browser";v="123", "Not:A-Brand";v="8", "Chromium";v="123"', true, 'miui-browser', true, '123.0.0', true, Engine::blink, true, '123.0.0'],
            ['"Not:A-Brand";v="8", "Chromium";v="156", "Neo";v="156"', true, 'neo-browser', true, '156.0.0', true, Engine::blink, true, '156.0.0'],
            ['"None";v="4", "Chromium";v="138", "Not.A/Brand";v="24"', false, null, false, null, true, Engine::blink, true, '138.0.0'],
            ['"Opera GX Android";v="3", "Opera GX Android";v="3", "Android WebView";v="149", "Chromium";v="149", "Not)A;Brand";v="24"', true, 'opera-gx', true, '3.0.0', true, Engine::blink, true, '149.0.0'],
            ['"Google Chrome";v="142", "Vivaldi";v="7.7", "Chromium";v="142", "Not_A Brand";v="99"', true, 'vivaldi', true, '7.7.0', true, Engine::blink, true, '142.0.0'],
        ];
    }
}
