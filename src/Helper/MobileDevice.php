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

namespace BrowserDetector\Helper;

use Override;

use function preg_match;

final class MobileDevice implements MobileDeviceInterface
{
    /**
     * Returns true if the give $useragent is from a mobile device
     *
     * @throws void
     */
    #[Override]
    public function isMobile(string $useragent): bool
    {
        if (
            preg_match(
                '/wpdesktop|zunewp7|xblwp7|windows (phone|mobile|ce)|polaris|playstation|sony ps2/i',
                $useragent,
            )
        ) {
            return true;
        }

        if (
            preg_match(
                '/(?<!v)xbox[ )\-_;]|googletv|eeepc|smart-?tv|sonydtv|hbbtv|gxt_dongle_3188|apple tv|mxl661l32|nettv|crkey|lenovog780|windows iot|netcast|raspbian|bravia|tablet pc [12]\.|automobile|netgem(?!ein)|wordpress|webos\.tv|lgwebostv|; ?lge? ?;(?!.*(sprint|boost))|^opera\/\d+\.\d+ \(linux mips|tclwebkit| omi\\/|vizios|wpe comcastappplatform|xfinity|roku[0-9 \/,;)]/i',
                $useragent,
            )
        ) {
            return false;
        }

        if (preg_match('/windows nt.*arm;/i', $useragent)) {
            return true;
        }

        if (
            preg_match(
                // "windows nt" is anchored per line and atomic, so the tail is scanned once, not once per
                // occurrence (CWE-1333)
                '/^(?>.*?windows nt).*(mobile safari|opera mobi|iphone|openwave)|fbid\/desktop|debian|windowswechat|macwechat|tv safari|andr[o0]id ?tv|g[o0][o0]gle ?tv|gsmart ?tv|iptv pro|prcmnovel_ios/im',
                $useragent,
            )
        ) {
            return false;
        }

        if (
            preg_match(
                // the CrOS\/Build part is simplified like in Desktop::isDesktopDevice() (same result, no quadratic
                // backtracking, CWE-1333)
                '/Puffin\/[\d.]+[MW]D|(?:CrOS [a-z0-9_]+ |Build\/R\d+-)\d+[\d.]+|MiTV-|VIDAA_TV|AppleTV/',
                $useragent,
            )
        ) {
            return false;
        }

        if (
            preg_match(
                '/UCWEB|Puffin\/[\d.]+[AIWM][TP]?|TBD\d{4}|TBD[BCG]\d{3,4}|(?<![a-zA-Z])iOS|^LG\\/|^lge-|^KWC|KDDI-/',
                $useragent,
            )
        ) {
            return true;
        }

        if (
            preg_match(
                '/networkingextension\/[\d.]+ .* ios\/|micromessenger|surftab|j2me\/midp|lenovotablet|[\/ (._\-]ios([ );\/.\-]|$)|terra_101|dino762|steelcore|vr safari|ecosia android/i',
                $useragent,
            )
        ) {
            return true;
        }

        if (
            preg_match(
                '/windows nt|macos\/|nook browser|linux i686|linux x86_64|windows 9[58]/i',
                $useragent,
            )
        ) {
            return false;
        }

        return (bool) preg_match(
            '/mobile;|mobileok|[- ]mobile(?! connect)|office mobile|tablet|(?<!a)phone(?!losers)|wireless|(?<!ninesky-|like )android|adr |iph(one|\d)|ip[ao]d|(?<!sn)ipd\d|samsung(?!browser|-agent)|j2me|micromax|htc(?!o)|karbonn|hisense|docomo|siemens(?! ?(a\/s|testmanager|lms|ag))|ktouch|portalmmm|rim tablet|jolla|iball|symbos|symbian|remixos|webos|velocitymicro|samsung-(gt|sph)|lenovo|lumia|padfone|xda_diamond_2|transformer tf|touchpad|toshiba_ac_and_az|hpwos|silk|wap-browser|sailfish|crowsnest|folio_and_a|m2 note|spice qt-75|spark284|lemon b556|wetab|dataaccessd|lenovotablet|qtcarbrowser|onebrowser|stitcher|rss_?radio|antennapod|antenna\/|podcruncher|captivenetworksupport|\bios[;\/]|audioboom.com\/boos|beyondpod|st80208|\[fban|wap2|up\.link|up\.browser|series ?[46]0|pocket ?pc|palm(?!a)|opera mobi|opera mini|openwave|obigo|nokia|nintendo|netfront|mqqbrowser|midp|meego|maemo|look-alike|like mac os x|kindle|juc ?\(linux; ?u;|iuc\(u;ios|hp-tablet|hd_mini_t|gingerbread|folio100|foma|firefox or ie|embider|danger hiptop|cldc|blazer|dalvik|firebolt|blackberry|bb10; ?(kbd|touch)|\b(bada|brew|mtk)\b|\btcl\b(?! http client)|aspen simulator|arm; touch|wap browser|kyy21|ebrd1101|ebrd1201|huawei-u8651|(?<!i)tizen|tecno[ _]|sonyericsson|lg[ \-]|(?<!ma)cos ?\d|cricket|mz601|clt-l29|ios\.watch|kddi|kyocera|threadx|watchos|iphone|mobilesafari\/.*cfnetwork|yunos|[\/ ]ios\/|nucleus rtos|web0s|sec-sgh|^sendo|^sharp-|^sie-|^zte-|^fly-|had-w24|sonos|apple watch|sony\/?([lms][gt]|c)|^pantech|^philips(?! http)|^mot-|^motorola-|^lge?[\/\- ]?([0-9bgklmpu])[0-9b-glmstux]|^lge?-| lge |jig browser|^nec-|^panasonic|^portalmmm|^pt-|^qc-|^sagem[ -]|watch\d|ericsson|^sm-t\d{3}|^sph-l\d{3}|^stv\d{3}|^thl |^v[ks]\d{3}|^xt\d{3}|^audiovox-|^cdm-|omdroid|^mitsu\\/|^konka|^softbank|^spice|^huawei-|^asus-|^amoi[- ]|^alcatel-|^sonyso-|playbook|^echo\\/|pocketbook\\//i',
            $useragent,
        );
    }
}
