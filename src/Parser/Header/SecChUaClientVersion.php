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

use BrowserDetector\Version\ForcedNullVersion;
use BrowserDetector\Version\VersionInterface;
use Override;
use UaParser\ClientVersionInterface;

use function array_first;
use function array_key_first;
use function mb_strtolower;

final class SecChUaClientVersion implements ClientVersionInterface
{
    use SetVersionTrait;
    use SortTrait;

    /** @throws void */
    #[Override]
    public function hasClientVersion(string $value): bool
    {
        $list = $this->sort($value);

        if ($list === []) {
            return false;
        }

        $key  = array_key_first($list);
        $code = mb_strtolower($key);

        return $code !== 'none';
    }

    /**
     * @throws void
     *
     * @phpcs:disable SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    #[Override]
    public function getClientVersion(string $value, string | null $code = null): VersionInterface
    {
        $list = $this->sort($value);

        if ($list === []) {
            return new ForcedNullVersion();
        }

        $version = array_first($list);
        $key     = array_key_first($list);
        $code    = mb_strtolower($key);

        if ($version === null || $code === 'none') {
            return new ForcedNullVersion();
        }

        return $this->setVersion($version);
    }
}
