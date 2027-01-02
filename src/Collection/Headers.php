<?php

/**
 * This file is part of the browser-detector package.
 *
 * Copyright (c) 2012-2027, Thomas Mueller <mimmi20@live.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace BrowserDetector\Collection;

use BrowserDetector\Loader\Data\ClientData;
use BrowserDetector\Loader\Data\DeviceData;
use BrowserDetector\Loader\DeviceLoaderFactoryInterface;
use BrowserDetector\Parser\Header\Exception\VersionContainsDerivateException;
use BrowserDetector\Version\Exception\NotNumericException;
use BrowserDetector\Version\FireOs;
use BrowserDetector\Version\ForcedNullVersion;
use BrowserDetector\Version\LineageOs;
use BrowserDetector\Version\NullVersion;
use BrowserDetector\Version\VersionBuilder;
use BrowserDetector\Version\VersionInterface;
use Psr\Log\LoggerInterface;
use UaArchitecture\Architecture;
use UaBits\Bits;
use UaDeviceType\Type;
use UaFormFactor\FormFactor;
use UaLoader\BrowserLoaderInterface;
use UaLoader\Data\ClientDataInterface;
use UaLoader\Data\DeviceDataInterface;
use UaLoader\EngineLoaderInterface;
use UaLoader\Exception\NotFoundException;
use UaLoader\PlatformLoaderInterface;
use UaRequest\GenericRequestInterface;
use UaRequest\Header\HeaderInterface;
use UaResult\Browser\Browser;
use UaResult\Browser\BrowserInterface;
use UaResult\Company\Company;
use UaResult\Device\Device;
use UaResult\Device\Display;
use UaResult\Engine\Engine;
use UaResult\Engine\EngineInterface;
use UaResult\Os\Os;
use UaResult\Os\OsInterface;
use UnexpectedValueException;

use function array_filter;
use function array_first;
use function array_key_exists;
use function array_last;
use function array_map;
use function assert;
use function explode;
use function in_array;
use function is_string;
use function mb_strtolower;
use function sprintf;
use function str_contains;

final readonly class Headers
{
    /** @var array<non-empty-string, HeaderInterface> */
    private array $headers;

    /** @throws void */
    public function __construct(
        GenericRequestInterface $genericRequest,
        private LoggerInterface $logger,
        private DeviceLoaderFactoryInterface $deviceLoaderFactory,
        private PlatformLoaderInterface $platformLoader,
        private BrowserLoaderInterface $browserLoader,
        private EngineLoaderInterface $engineLoader,
    ) {
        $this->headers = $genericRequest->getHeaders();
    }

    /** @throws void */
    public function getDeviceArchitecture(): Architecture
    {
        $headersWithDeviceArchitecture = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceArchitecture(),
        );

        $deviceArchitectureHeader = array_first($headersWithDeviceArchitecture);

        if ($deviceArchitectureHeader instanceof HeaderInterface) {
            return $deviceArchitectureHeader->getDeviceArchitecture();
        }

        return Architecture::unknown;
    }

    /** @throws void */
    public function getDeviceFormFactor(): FormFactor
    {
        $headersWithDeviceFormFactors = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceFormFactor(),
        );

        $deviceFormFactorsHeader = array_first($headersWithDeviceFormFactors);

        if ($deviceFormFactorsHeader instanceof HeaderInterface) {
            return array_last(
                $deviceFormFactorsHeader->getDeviceFormFactor(),
            ) ?? FormFactor::unknown;
        }

        return FormFactor::unknown;
    }

    /** @throws void */
    public function getDeviceBitness(): Bits
    {
        $headersWithDeviceBitness = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceBitness(),
        );

        $deviceBitnessHeader = array_first($headersWithDeviceBitness);

        if ($deviceBitnessHeader instanceof HeaderInterface) {
            return $deviceBitnessHeader->getDeviceBitness();
        }

        return Bits::unknown;
    }

    /** @throws void */
    public function getDeviceIsWow64(): bool | null
    {
        $headersWithDeviceIsWow64 = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceIsWow64(),
        );

        $deviceIsWow64Header = array_first($headersWithDeviceIsWow64);

        if ($deviceIsWow64Header instanceof HeaderInterface) {
            return $deviceIsWow64Header->getDeviceIsWow64();
        }

        return null;
    }

    /** @throws void */
    public function getDeviceIsMobile(): bool | null
    {
        $headersWithDeviceMobile = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceIsMobile(),
        );

        $deviceMobileHeader = array_first($headersWithDeviceMobile);

        if ($deviceMobileHeader instanceof HeaderInterface) {
            return $deviceMobileHeader->getDeviceIsMobile();
        }

        return null;
    }

    /**
     * detect the engine data
     *
     * @throws void
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength
     */
    public function getEngineData(
        \UaData\EngineInterface $engine,
        string | null $engineCodenameFromClient,
        BrowserInterface $browser,
        string | null $platformName,
    ): EngineInterface {
        $engineHeader   = null;
        $detectedEngine = $engine;
        $isIos          = mb_strtolower($platformName ?? '') === 'ios';

        if ($engine === \BrowserDetector\Data\Engine::unknown && !$isIos) {
            $headersWithEngineName = array_filter(
                $this->headers,
                static fn (HeaderInterface $header): bool => $header->hasEngineCode(),
            );

            $engines = array_map(
                static function (HeaderInterface $engineHeader): \UaData\EngineInterface {
                    try {
                        return $engineHeader->getEngineCode();
                    } catch (\UaRequest\Exception\NotFoundException) {
                        // do nothing
                    }

                    return \BrowserDetector\Data\Engine::unknown;
                },
                $headersWithEngineName,
            );

            $firstEngine = array_first($engines);

            assert($firstEngine instanceof \UaData\EngineInterface || $firstEngine === null);

            switch ($firstEngine) {
                case \BrowserDetector\Data\Engine::blink:
                    $lastEngine   = array_last($engines);
                    $engineHeader = array_first($headersWithEngineName);

                    $detectedEngine = $firstEngine;

                    if ($lastEngine === \BrowserDetector\Data\Engine::unknown) {
                        $lastEngine = \BrowserDetector\Data\Engine::fromName(
                            (string) $engineCodenameFromClient,
                        );
                    }

                    switch ($lastEngine) {
                        case \BrowserDetector\Data\Engine::gecko:
                            if ($browser->getName() === 'Firefox') {
                                $detectedEngine = $lastEngine;
                                $engineHeader   = array_last($headersWithEngineName);
                            }

                            break;
                        case \BrowserDetector\Data\Engine::webkit:
                            if ($browser->getName() === 'Chrome for iOS') {
                                $detectedEngine = $lastEngine;
                                $engineHeader   = array_last($headersWithEngineName);
                            }

                            break;
                        default:
                            // do nothing
                    }

                    break;
                default:
                    $detectedEngine = $firstEngine;

                    if (
                        !$detectedEngine instanceof \UaData\EngineInterface
                        || $detectedEngine === \BrowserDetector\Data\Engine::unknown
                    ) {
                        $detectedEngine = \BrowserDetector\Data\Engine::fromName(
                            (string) $engineCodenameFromClient,
                        );
                    }

                    break;
            }
        } elseif ($isIos) {
            $detectedEngine = \BrowserDetector\Data\Engine::webkit;
        }

        if ($detectedEngine instanceof \UaData\EngineInterface) {
            $engineVersions = $this->getEngineVersions($detectedEngine);

            switch ($detectedEngine) {
                case \BrowserDetector\Data\Engine::gecko:
                    $engineVersion = $engineVersions['user-agent'];

                    break;
                case \BrowserDetector\Data\Engine::webkit:
                    $engineVersion = match ($browser->getName()) {
                        'Chrome for iOS' => $engineVersions['user-agent'],
                        default => array_first($engineVersions),
                    };

                    if ($browser->getName() === 'Firefox') {
                        $detectedEngine = \BrowserDetector\Data\Engine::gecko;
                        $engineVersion  = $engineVersions['user-agent'];
                    }

                    try {
                        $clientVersion = $browser->getVersion()->getVersion(
                            VersionInterface::IGNORE_MICRO,
                        );
                    } catch (UnexpectedValueException) {
                        $clientVersion = 0.0;
                    }

                    if (!$isIos && $browser->getName() === 'Opera' && (float) $clientVersion < 15.0) {
                        $detectedEngine = \BrowserDetector\Data\Engine::presto;
                        $engineVersion  = $engineVersions['user-agent'];
                    }

                    break;
                default:
                    $engineVersion = array_first($engineVersions);

                    break;
            }

            if ($detectedEngine !== \BrowserDetector\Data\Engine::unknown) {
                try {
                    $engineFrom = $this->engineLoader->loadFromEngine(
                        engine: $detectedEngine,
                        useragent: $engineHeader instanceof HeaderInterface ? $engineHeader->getValue() : '',
                    );

                    if (
                        $engineVersion instanceof VersionInterface
                        && $engineVersion->getVersion() !== null
                    ) {
                        return $engineFrom->withVersion($engineVersion);
                    }

                    return $engineFrom;
                } catch (UnexpectedValueException $e) {
                    $this->logger->error($e);
                }
            }
        }

        return new Engine(
            name: null,
            manufacturer: new Company(type: 'unknown', name: null, brandname: null),
            version: $engineVersion ?? new NullVersion(),
        );
    }

    /**
     * detect the client data
     *
     * @throws void
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength
     */
    public function getClientData(): ClientDataInterface
    {
        $headersWithClientCode = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasClientCode(),
        );

        $clientCodes = array_map(
            static fn (HeaderInterface $clientHeader): string | null => $clientHeader->getClientCode(),
            $headersWithClientCode,
        );

        $firstClientCodename = array_first($clientCodes);
        $clientCodename      = $firstClientCodename;
        $chromeClientVersion = null;

        if (!is_string($firstClientCodename)) {
            return new ClientData(
                browser: new Browser(
                    name: null,
                    manufacturer: new Company(type: 'unknown', name: null, brandname: null),
                    version: new NullVersion(),
                    type: \UaBrowserType\Type::Unknown,
                    bits: Bits::unknown,
                ),
                engine: null,
            );
        }

        switch ($firstClientCodename) {
            case 'android webview':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename) && $lastClientCodename !== $firstClientCodename) {
                    $clientCodename = $lastClientCodename;
                    $clientHeader   = array_last($headersWithClientCode);
                }

                break;
            case 'chromium':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'opera':
                        case 'silk':
                        case 'adblock-browser':
                        case 'google-nest-hub':
                        case 'chrome for ios':
                        case 'ecosia':
                        case 'firefox':
                        case 'headline bot':
                        case 'hubspot crawler':
                        case 'headless-chrome':
                        case 'samsungbrowser':
                        case 'edge':
                        case 'google-search':
                        case 'iron':
                        case 'aol-desktop':
                        case 'qtwebengine':
                        case 'pumoxbot':
                        case 'sogou-web-spider':
                        case 'qqbrowser':
                        case 'googlebot':
                        case 'audisto-crawler':
                        case 'meta-external-agent':
                        case 'avast-secure-browser':
                        case 'urlsuma-bot':
                        case 'sender-bot':
                        case 'chatgpt-user-bot':
                        case 'applebot':
                        case 'meta-webindexer':
                        case 'safari':
                        case 'oai-searchbot':
                        case 'barrierefrei-finder-bot':
                        case 'sitekiosk':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        case 'chrome':
                            $headersWithPlatformCode = array_filter(
                                $this->headers,
                                static fn (HeaderInterface $header): bool => $header->hasPlatformCode(),
                            );

                            try {
                                $platformCodes = array_map(
                                    static fn (HeaderInterface $platformHeader): \UaData\OsInterface => $platformHeader->getPlatformCode(),
                                    $headersWithPlatformCode,
                                );
                            } catch (\UaRequest\Exception\NotFoundException) {
                                $platformCodes = [\BrowserDetector\Data\Os::unknown];
                            }

                            if (($platformCodes['sec-ch-ua-platform'] ?? null) === \BrowserDetector\Data\Os::linux) {
                                $clientCodename = $lastClientCodename;
                                $clientHeader   = array_last($headersWithClientCode);

                                $clientVersions      = $this->getClientVersions($clientCodename);
                                $chromeClientVersion = array_last($clientVersions);
                            }

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'chrome':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'opera':
                        case 'silk':
                        case 'adblock-browser':
                        case 'google-nest-hub':
                        case 'chrome for ios':
                        case 'ecosia':
                        case 'duck-assist-bot':
                        case 'sogou-web-spider':
                        case 'googlebot':
                        case 'google-search':
                        case 'webpagetest':
                        case 'facebook-lite':
                        case 'lighthouse':
                        case 'pageburst':
                        case 'brightedge crawler':
                        case 'adsbot-google-mobile':
                        case 'quark':
                        case 'seolyt-bot':
                        case 'bingsearch':
                        case 'chatgpt-user-bot':
                        case 'google-inspectiontool':
                        case 'keys-so':
                        case 'meta-external-agent':
                        case 'huawei-mobile-services':
                        case 'duckduck-bot':
                        case 'petalbot':
                        case 'instagram-app':
                        case 'mistral-ai-user':
                        case 'meta-webindexer':
                        case 'cohere-ai':
                        case 'facebook-app':
                        case 'shap-bot':
                        case 'tiktok':
                        case 'perplexity-bot':
                        case 'sender-bot':
                        case 'kakao-bot':
                        case 'reconx-l2s':
                        case 'deepseek-bot':
                        case 'ai2bot':
                        case 'oai-ads-bot':
                        case 'oai-searchbot':
                        case 'yisouspider':
                        case 'bonprix-app':
                        case 'obsidian':
                        case 'xai-bot':
                        case 'meta-external-fetcher':
                        case 'google-extended':
                        case 'sebot-wa':
                        case 'liberatori-bot':
                        case 'wechat-app':
                        case 'google-news':
                        case '360-speed-browser':
                        case 'functionize':
                        case 'xtract-bot':
                        case 'company-enricher':
                        case 'page-source-search-bot':
                        case 'merchant-research-bot':
                        case 'cloudflare-web-scanner':
                        case 'xtracta-bot':
                        case 'anti-browser-spy':
                        case 'i-ask-bot':
                        case 'claude-agent':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'headless-chrome':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'amazon-bot':
                        case 'facebook-crawler':
                        case 'headline bot':
                        case 'hanalei-bot':
                        case 'statistik-hessen':
                        case 'claude-bot':
                        case 'meta-external-agent':
                        case 'abeval-bot':
                        case 'petalbot':
                        case 'crawl-bot':
                        case 'scrapy':
                        case 'seekportbot':
                        case 'product-lookout-bot':
                        case 'everphone-contact-bot':
                        case 'snapchat-ads':
                        case 'clearscope-bot':
                        case 'quillbot':
                        case 'branchenbuch-bot':
                        case 'yisouspider':
                        case 'kagi-fetcher':
                        case 'agent-hunt-research':
                        case 'minaki-bot':
                        case 'term-scope-bot':
                        case 'bodds-discovery':
                        case 'web-image-collection-research':
                        case 'google-search':
                        case 'compliance-index-bot':
                        case 'dataprovider-spider':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'brave':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'pageburst':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'huawei-browser':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'huawei-mobile-services':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'edge':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'chatgpt-user-bot':
                        case 'sender-bot':
                        case 'reconx-l2s':
                        case 'opera':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'lightpanda':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'lightpanda-test-crawler':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'opera':
                $lastClientCodename = array_last($clientCodes);
                $clientHeader       = array_first($headersWithClientCode);

                if (is_string($lastClientCodename)) {
                    switch ($lastClientCodename) {
                        case 'facebook-app':
                            $clientCodename = $lastClientCodename;
                            $clientHeader   = array_last($headersWithClientCode);

                            break;
                        default:
                            // do nothing
                    }
                }

                break;
            case 'keplr-app':
            case 'lookr-app':
            case 'kimi-app':
            case 'opera-mini':
            case 'baidu-box-app-lite':
            case 'baidu-box-app':
            case 'nytimes-crossword':
            case 'visha':
            case 'search-craft':
            case 'duckduck-app':
                $clientHeader = array_last($headersWithClientCode);

                break;
            default:
                $clientHeader = array_first($headersWithClientCode);

                break;
        }

        assert($clientHeader instanceof HeaderInterface);

        $headersWithClientCodeFiltered = array_filter(
            $clientCodes,
            static fn (string | null $clientCode): bool => $clientCodename === $clientCode,
        );

        $clientVersions = $this->getClientVersions($clientCodename);
        $clientVersion  = match ($clientCodename) {
            'miui-browser', 'huawei-browser', 'hola', 'tusk-browser', 'ojr-browser', 'surfy-browser', 'smartview-browser', 'vibe-mate', 'vd-browser', 'arvin-browser', 'sp-browser', 'duckduck-bot' => $clientVersions['user-agent'] ?? array_last(
                $clientVersions,
            ),
            'vivaldi', 'samsungbrowser', 'yowser' => array_key_exists(
                'sec-ch-ua-full-version-list',
                $headersWithClientCodeFiltered,
            ) ? $clientVersions['sec-ch-ua-full-version-list']
                : (array_key_exists('sec-ch-ua', $headersWithClientCodeFiltered)
                    ? $clientVersions['sec-ch-ua']
                    : (array_key_exists('user-agent', $headersWithClientCodeFiltered)
                        ? $clientVersions['user-agent']
                        : array_last($clientVersions)
                    )
                ),
            'chrome' => $chromeClientVersion
                ?? $clientVersions['sec-ch-ua-full-version-list']
                ?? $clientVersions['sec-ch-ua']
                ?? $clientVersions['sec-ch-ua-full-version']
                ?? array_last($clientVersions),
            default => array_key_exists(
                'sec-ch-ua-full-version-list',
                $headersWithClientCodeFiltered,
            ) ? $clientVersions['sec-ch-ua-full-version-list']
                : (array_key_exists('sec-ch-ua', $headersWithClientCodeFiltered)
                    ? ($clientVersions['sec-ch-ua-full-version'] ?? $clientVersions['sec-ch-ua'])
                    : (array_key_exists('user-agent', $headersWithClientCodeFiltered)
                        ? $clientVersions['user-agent']
                        : array_last($clientVersions)
                    )
                ),
        };

        // if (
        //     array_key_exists('user-agent', $headersWithClientCode)
        //     && ($headersWithClientCode['user-agent'] ?? null)?->getValue() === 'MerchantResearchBot/1.0 (+https://example.org/crawler; contact: abuse@example.org)'/**/
        // ) {
        //     var_dump($headersWithClientCode, $clientCodes, $clientVersions);
        //
        //     exit;
        // }

        try {
            $clientData = $this->browserLoader->load(
                key: (string) $clientCodename,
                useragent: $clientHeader->getValue(),
            );

            if ($clientVersion?->getVersion() !== null) {
                $client = $clientData->getClient();

                return new ClientData(
                    browser: $client->withVersion($clientVersion),
                    engine: $clientData->getEngine(),
                );
            }

            return $clientData;
        } catch (UnexpectedValueException $e) {
            $this->logger->error($e, ['headers' => $this->headers]);
        }

        return new ClientData(
            browser: new Browser(
                name: null,
                manufacturer: new Company(type: 'unknown', name: null, brandname: null),
                version: new NullVersion(),
                type: \UaBrowserType\Type::Unknown,
                bits: Bits::unknown,
            ),
            engine: null,
        );
    }

    /**
     * detect the platform data
     *
     * @throws void
     */
    public function getPlatformData(string | null $platformCodenameFromDevice): OsInterface
    {
        $headersWithPlatformCode = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasPlatformCode(),
        );

        try {
            $platformCodes = array_map(
                static fn (HeaderInterface $platformHeader): \UaData\OsInterface => $platformHeader->getPlatformCode(),
                $headersWithPlatformCode,
            );
        } catch (\UaRequest\Exception\NotFoundException) {
            $platformCodes = [\BrowserDetector\Data\Os::unknown];
        }

        $firstPlatformCode = array_first($platformCodes);
        $os                = \BrowserDetector\Data\Os::fromName((string) $platformCodenameFromDevice);

        if (
            (
                $firstPlatformCode instanceof \UaData\OsInterface
                && $firstPlatformCode === \BrowserDetector\Data\Os::unknown
            )
            || !$firstPlatformCode instanceof \UaData\OsInterface
        ) {
            $firstPlatformCode = $os;
        }

        if ($firstPlatformCode instanceof \UaData\OsInterface) {
            $platform       = $firstPlatformCode;
            $platformHeader = array_first($headersWithPlatformCode);
            $versionHeader  = null;

            switch ($firstPlatformCode) {
                case \BrowserDetector\Data\Os::linux:
                    $lastPlatformCode = array_last($platformCodes);

                    if (
                        $lastPlatformCode instanceof \UaData\OsInterface
                        && $lastPlatformCode !== $firstPlatformCode
                        && $lastPlatformCode !== \BrowserDetector\Data\Os::unknown
                    ) {
                        $platform       = $lastPlatformCode;
                        $platformHeader = array_last($headersWithPlatformCode);

                        // the platform version client hint belongs to Linux, not to the selected platform
                        $versionHeader = $platformHeader;
                    } else {
                        $platformHeader = array_first($headersWithPlatformCode);
                    }

                    break;
                case \BrowserDetector\Data\Os::macosx:
                    $lastPlatformCode = array_last($platformCodes);
                    $platformHeader   = array_first($headersWithPlatformCode);

                    if ($lastPlatformCode instanceof \UaData\OsInterface) {
                        switch ($lastPlatformCode) {
                            case \BrowserDetector\Data\Os::ios:
                            case \BrowserDetector\Data\Os::android:
                                $platform       = $lastPlatformCode;
                                $platformHeader = array_last($headersWithPlatformCode);

                                // the platform version client hint belongs to macOS, not to the selected platform
                                $versionHeader = $platformHeader;

                                break;
                            default:
                                // do nothing
                        }
                    }

                    break;
                case \BrowserDetector\Data\Os::windows:
                    $lastPlatformCode = array_last($platformCodes);
                    $platformHeader   = array_first($headersWithPlatformCode);

                    $headersWithPlatformVersion = array_filter(
                        $this->headers,
                        static fn (HeaderInterface $header): bool => $header->hasPlatformVersion(),
                    );

                    if (
                        $lastPlatformCode instanceof \UaData\OsInterface
                        && !array_key_exists('sec-ch-ua-platform-version', $headersWithPlatformVersion)
                        && in_array(
                            $lastPlatformCode,
                            [\BrowserDetector\Data\Os::windows10, \BrowserDetector\Data\Os::windowsnt62, \BrowserDetector\Data\Os::windowsnt61, \BrowserDetector\Data\Os::windowsnt, \BrowserDetector\Data\Os::ios, \BrowserDetector\Data\Os::android, \BrowserDetector\Data\Os::macosx],
                            strict: true,
                        )
                    ) {
                        $platform       = $lastPlatformCode;
                        $platformHeader = array_last($headersWithPlatformCode);
                    }

                    break;
                case \BrowserDetector\Data\Os::android:
                    $lastPlatformCode = array_last($platformCodes);

                    if (
                        $lastPlatformCode instanceof \UaData\OsInterface
                        && in_array(
                            $lastPlatformCode,
                            [\BrowserDetector\Data\Os::fireos, \BrowserDetector\Data\Os::harmonyos, \BrowserDetector\Data\Os::picoOS, \BrowserDetector\Data\Os::chromeos, \BrowserDetector\Data\Os::hyperOS],
                            strict: true,
                        )
                    ) {
                        $platform       = $lastPlatformCode;
                        $platformHeader = array_last($headersWithPlatformCode);
                    } elseif ($os === \BrowserDetector\Data\Os::fireos) {
                        $platform       = $os;
                        $platformHeader = null;
                    } else {
                        $platformHeader = array_first($headersWithPlatformCode);
                    }

                    break;
                default:
                    // do nothing
                    break;
            }

            assert($platformHeader instanceof HeaderInterface || $platformHeader === null);

            $platformVersion = match ($platform) {
                \BrowserDetector\Data\Os::lineageos => $this->getVersionForLineageOs(),
                \BrowserDetector\Data\Os::fireos => $this->getVersionForFireOs(),
                \BrowserDetector\Data\Os::windows => $this->getVersionForWindows(),
                \BrowserDetector\Data\Os::chromeos => $this->getVersionForChromeOs(),
                default => $this->getVersionForGeneric($platform, $platformHeader, $versionHeader),
            };

            if ($platform === \BrowserDetector\Data\Os::windows) {
                assert($platformVersion instanceof VersionInterface);

                try {
                    $platform = match ($platformVersion->getVersion(VersionInterface::IGNORE_MICRO)) {
                        '11.0' => \BrowserDetector\Data\Os::windows11,
                        '10.0' => \BrowserDetector\Data\Os::windows10,
                        '8.1' => \BrowserDetector\Data\Os::windowsnt63,
                        '8.0' => \BrowserDetector\Data\Os::windowsnt62,
                        '7.0' => \BrowserDetector\Data\Os::windowsnt61,
                        '6.0' => \BrowserDetector\Data\Os::windowsnt60,
                        '5.2' => \BrowserDetector\Data\Os::windowsnt52,
                        '5.1' => \BrowserDetector\Data\Os::windowsnt51,
                        '5.0' => \BrowserDetector\Data\Os::windowsnt50,
                        default => \BrowserDetector\Data\Os::windows,
                    };
                } catch (UnexpectedValueException) {
                    // do nothing here
                }
            }

            if ($platform !== \BrowserDetector\Data\Os::unknown) {
                try {
                    $platformFromOs = $this->platformLoader->loadFromOs(
                        os: $platform,
                        useragent: $platformHeader instanceof HeaderInterface ? $platformHeader->getValue() : '',
                    );

                    if (
                        $platformVersion instanceof VersionInterface
                        && ($platformVersion instanceof ForcedNullVersion || $platformVersion->getVersion() !== null)
                    ) {
                        return $platformFromOs->withVersion($platformVersion);
                    }

                    return $platformFromOs;
                } catch (UnexpectedValueException $e) {
                    $this->logger->error($e);
                }
            }
        }

        return new Os(
            name: null,
            marketingName: null,
            manufacturer: new Company(type: 'unknown', name: null, brandname: null),
            version: new NullVersion(),
            bits: Bits::unknown,
        );
    }

    /**
     * detect the device data
     *
     * @throws void
     */
    public function getDeviceData(): DeviceDataInterface
    {
        $headersWithDeviceCode = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasDeviceCode(),
        );

        $deviceHeader   = array_first($headersWithDeviceCode);
        $deviceCodename = null;

        if ($deviceHeader instanceof HeaderInterface) {
            $deviceCodename = $deviceHeader->getDeviceCode();
        }

        if ($deviceCodename !== null && $deviceCodename !== '' && str_contains($deviceCodename, '=')) {
            [$company, $key] = explode('=', $deviceCodename, 2);

            try {
                $deviceLoader = ($this->deviceLoaderFactory)($company);

                return $deviceLoader->load($key);
            } catch (NotFoundException $e) {
                $this->logger->error(
                    new UnexpectedValueException(
                        sprintf(
                            'Device "%s" of Manufacturer "%s" was not found from device code %s',
                            $key,
                            $company,
                            $deviceCodename,
                        ),
                        0,
                        $e,
                    ),
                );
            }
        }

        return new DeviceData(
            device: new Device(
                architecture: Architecture::unknown,
                deviceName: null,
                marketingName: null,
                manufacturer: new Company(type: 'unknown', name: null, brandname: null),
                brand: new Company(type: 'unknown', name: null, brandname: null),
                type: Type::Unknown,
                display: new Display(),
                dualOrientation: null,
                simCount: null,
                bits: Bits::unknown,
            ),
            os: null,
        );
    }

    /**
     * @return array<string, VersionInterface>
     *
     * @throws void
     */
    private function getEngineVersions(\UaData\EngineInterface $engine): array
    {
        $headersWithEngineVersion = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasEngineVersion(),
        );

        return array_map(
            static fn (HeaderInterface $engineVersionHeader): VersionInterface => $engineVersionHeader->getEngineVersionWithEngine(
                $engine,
            ),
            $headersWithEngineVersion,
        );
    }

    /**
     * @return array<string, VersionInterface>
     *
     * @throws void
     */
    private function getClientVersions(string | null $clientCodename): array
    {
        $headersWithClientVersion = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasClientVersion(),
        );

        return array_map(
            static fn (HeaderInterface $clientVersionHeader): VersionInterface => $clientVersionHeader->getClientVersion(
                $clientCodename,
            ),
            $headersWithClientVersion,
        );
    }

    /**
     * @param HeaderInterface|null $versionHeader the header the platform was detected from, if the platform version client hint does not belong to that platform
     *
     * @throws VersionContainsDerivateException
     */
    private function getPlatformVersion(
        \UaData\OsInterface $os,
        HeaderInterface | null $versionHeader = null,
    ): VersionInterface {
        if ($versionHeader?->hasPlatformVersion()) {
            return $versionHeader->getPlatformVersionWithOs($os);
        }

        $headersWithPlatformVersion = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasPlatformVersion(),
        );

        if ($versionHeader instanceof HeaderInterface) {
            unset($headersWithPlatformVersion['sec-ch-ua-platform-version']);
        }

        $platformHeaderVersion = array_first($headersWithPlatformVersion);

        if ($platformHeaderVersion instanceof HeaderInterface) {
            return $platformHeaderVersion->getPlatformVersionWithOs($os);
        }

        return new NullVersion();
    }

    /** @throws void */
    private function getVersionForLineageOs(): VersionInterface
    {
        try {
            $androidVersion = $this->getPlatformVersion(\BrowserDetector\Data\Os::android)->getVersion(
                VersionInterface::IGNORE_MINOR_IF_EMPTY,
            );

            $lineageOs = new LineageOs(new VersionBuilder());

            return $lineageOs->getVersion($androidVersion ?? '');
        } catch (VersionContainsDerivateException | UnexpectedValueException | NotNumericException) {
            // do nothing
        }

        return new NullVersion();
    }

    /** @throws void */
    private function getVersionForFireOs(): VersionInterface
    {
        try {
            $androidVersion = $this->getPlatformVersion(\BrowserDetector\Data\Os::android)->getVersion(
                VersionInterface::IGNORE_MINOR_IF_EMPTY,
            );

            $fireOs = new FireOs(new VersionBuilder());

            return $fireOs->getVersion($androidVersion ?? '');
        } catch (VersionContainsDerivateException | UnexpectedValueException | NotNumericException) {
            // do nothing
        }

        return new NullVersion();
    }

    /** @throws void */
    private function getVersionForChromeOs(): VersionInterface
    {
        $platform = \BrowserDetector\Data\Os::chromeos;

        $headersWithPlatformVersion = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasPlatformVersion(),
        );

        $platformHeaderVersion = array_last($headersWithPlatformVersion);

        if ($platformHeaderVersion instanceof HeaderInterface) {
            return $platformHeaderVersion->getPlatformVersionWithOs($platform);
        }

        return new NullVersion();
    }

    /** @throws void */
    private function getVersionForGeneric(
        \UaData\OsInterface &$os,
        HeaderInterface | null $platformHeader,
        HeaderInterface | null $versionHeader,
    ): VersionInterface {
        try {
            return $this->getPlatformVersion($os, $versionHeader);
        } catch (VersionContainsDerivateException $e) {
            $derivate = $e->getDerivate();

            if ($platformHeader instanceof HeaderInterface && $derivate !== '') {
                try {
                    $derivateOs = $platformHeader->getPlatformCode($derivate);

                    if ($derivateOs !== \BrowserDetector\Data\Os::unknown) {
                        $os = $derivateOs;
                    }
                } catch (\UaRequest\Exception\NotFoundException) {
                    // do nothing
                }
            }
        }

        return new NullVersion();
    }

    /** @throws void */
    private function getVersionForWindows(): VersionInterface
    {
        $platform = \BrowserDetector\Data\Os::windows;

        $headersWithPlatformVersion = array_filter(
            $this->headers,
            static fn (HeaderInterface $header): bool => $header->hasPlatformVersion(),
        );

        if (array_key_exists('sec-ch-ua-platform-version', $headersWithPlatformVersion)) {
            $platformHeaderVersion = $headersWithPlatformVersion['sec-ch-ua-platform-version'];
        } else {
            $platformHeaderVersion = array_last($headersWithPlatformVersion);

            $platform = \BrowserDetector\Data\Os::unknown;
        }

        if ($platformHeaderVersion instanceof HeaderInterface) {
            return $platformHeaderVersion->getPlatformVersionWithOs($platform);
        }

        return new NullVersion();
    }
}
