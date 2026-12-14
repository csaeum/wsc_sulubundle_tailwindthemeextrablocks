<?php

declare(strict_types=1);

/*
 * This file is part of WscSuluBundleTailwindThemeExtraBlocks.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Wsc\SuluBundleTailwindThemeExtraBlocks\Tests;

use Composer\InstalledVersions;

/**
 * Finds the installed theme bundle (itech-world/sulu-tailwind-theme-bundle).
 *
 * Contract tests that compare this bundle with the theme bundle need its files.
 * Without them (bundle not installed) those tests are skipped, never green by accident.
 */
final class ThemeBundleLocator
{
    private const PACKAGE = 'itech-world/sulu-tailwind-theme-bundle';

    /**
     * Absolute path of the theme bundle, or null when it is not installed.
     */
    public static function path(): ?string
    {
        try {
            if (!InstalledVersions::isInstalled(self::PACKAGE)) {
                return null;
            }

            $path = InstalledVersions::getInstallPath(self::PACKAGE);
        } catch (\OutOfBoundsException) {
            return null;
        }

        if (null === $path) {
            return null;
        }

        $real = realpath($path);

        return false !== $real ? $real : null;
    }

    /**
     * Absolute path of the project root of this bundle.
     */
    public static function root(): string
    {
        return \dirname(__DIR__);
    }
}
