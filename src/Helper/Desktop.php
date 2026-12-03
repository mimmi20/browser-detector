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

final class Desktop implements DesktopInterface
{
    /**
     * Returns true if the give $useragent is from a desktop device
     *
     * @throws void
     */
    #[Override]
    public function isDesktopDevice(string $useragent): bool
    {
        if (
            preg_match(
                '/windows ?(phone|iot|mobile|ce)|iemobile|lumia|xblwp7|zunewp7|wpdesktop|mobile version|microsoft windows; ppc| wds |wpos:|netgem(?!ein)|xoom|sm-r[0-9]{3}/i',
                $useragent,
            )
        ) {
            return false;
        }

        if (preg_match('/\b(PPC|PPC3|BSD)\b/', $useragent)) {
            return true;
        }

        // Windows + Linux + macOS
        if (
            preg_match(
                '/davclnt|revolt|microsoft outlook|wmplayer|lavf|nsplayer|windows|win(10|8|7|vista|xp|2000|98|95|nt|3[12]|me|9x)|barca|cygwin|the bat!|linux|debian|ubuntu|cros|tinybrowser|red hat modified|fedora|gentoo|slackware|macintosh|darwin|mac(_powerpc|book|mini|pro| ?os)|(for|ppc) mac|integrity|camino|pubsub|(os=|i|power)mac|syllable|morphos|dragonfly|charon|odyssey web browser|\(pc;|genix|ultrix|news-os|star-blade os|freebsd|openbsd|netbsd|bsd four|os\/2|warp|sunos|hp-?ux|beos|haiku|irix|solaris|openvms|aix|esx|unix|w3m|google desktop|eeepc|dillo|konqueror|eudora|masking-agent|safersurf|cybeye|google pp default|microsoft office|ms ?frontpage|akregator|installatron|lynx|osf1|libvlc|openvas|gvfs|centos|linspire|ibrowse|amigaos|mingw32|x11[;)]|nook browser|winhttp|ms-office|zoom\.mac|microsoft-cryptoapi|amiga-aweb|winhttprequest|linux core|os x|puffin\/[0-9.]+[mw]d|(?:warthog|wtos)(?:\/((?!1\.)\d+(?:\.\d+)*))?|fortigate|ddg_win/i',
                $useragent,
            )
        ) {
            return true;
        }

        return (bool) preg_match(
            // was "(?:CrOS ...|.*Build\/R\d+-)\d{4,5}\.\d+\.\d+[^)]*\) .* Chrome\/...|(?:CrOS ...|.*Build\/R\d+-)\d+[\d.]+";
            // same result: the first alternative implies the second, and a leading ".*" does not change whether
            // it matches. The unanchored ".*" rescanned the line from every position (CWE-1333).
            '/(?:CrOS [a-z0-9_]+ |Build\/R\d+-)\d+[\d.]+/',
            $useragent,
        );
    }
}
