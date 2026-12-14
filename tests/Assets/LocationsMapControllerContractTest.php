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

namespace Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\ThemeBundleLocator;

/**
 * Guards the JavaScript side of the locations block.
 *
 * The controller extends the map controller of the theme bundle and calls some
 * of its methods, which are not a public API. These tests read both files as
 * text and fail when the theme removes what this bundle relies on.
 */
final class LocationsMapControllerContractTest extends TestCase
{
    private const CONTROLLER = '/assets/controllers/locations_map_controller.js';

    private const PACKAGE = '/assets/package.json';

    private const MAP = '/templates/components/_locations_map.html.twig';

    private const THEME_CONTROLLER = '/assets/controllers/location_map_controller.js';

    #[Test]
    public function theControllerExtendsTheControllerOfTheTheme(): void
    {
        $controller = self::read(self::CONTROLLER);

        self::assertStringContainsString(
            "from '@itech-world/sulu-tailwind-theme-bundle/controllers/location_map_controller.js'",
            $controller
        );
        self::assertStringContainsString('extends LocationMapController', $controller);
        self::assertStringContainsString('fitBounds', $controller);
    }

    /**
     * The parent methods this controller calls or replaces still exist in the theme.
     */
    #[Test]
    public function theThemeStillOffersWhatTheControllerUses(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $parent = (string) file_get_contents($theme . self::THEME_CONTROLLER);
        foreach (['_initMap(', '_buildMarkerIcon(', '_setupCooperativeGestures(', 'static targets', 'markerIcon'] as $needle) {
            self::assertStringContainsString($needle, $parent, \sprintf('The theme controller has no "%s" any more.', $needle));
        }
        foreach ($this->usedParentValues() as $value) {
            self::assertMatchesRegularExpression('~\b' . $value . '\s*:~', $parent, \sprintf('The theme controller has no value "%s" any more.', $value));
        }
    }

    /**
     * Stimulus loads the controller under the name the template asks for.
     */
    #[Test]
    public function theControllerNameMatchesThePackageAndTheTemplate(): void
    {
        $package = json_decode(self::read(self::PACKAGE), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($package);
        self::assertSame('wsc-locations-map', $package['symfony']['controllers']['locations_map']['name'] ?? null);
        self::assertSame('controllers/locations_map_controller.js', $package['symfony']['controllers']['locations_map']['main'] ?? null);

        $map = self::read(self::MAP);
        self::assertStringContainsString('data-controller="wsc-locations-map"', $map);
        self::assertStringContainsString('data-consent-controller-value="wsc-locations-map"', $map);
    }

    /**
     * Every value the template passes is a value of the controller or of its parent.
     */
    #[Test]
    public function everyValueOfTheTemplateIsKnownToTheController(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $known = self::read(self::CONTROLLER) . (string) file_get_contents($theme . self::THEME_CONTROLLER);

        preg_match_all('~data-wsc-locations-map-([a-z-]+)-value=~', self::read(self::MAP), $matches);
        self::assertNotEmpty($matches[1]);

        foreach ($matches[1] as $attribute) {
            $name = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $attribute))));
            self::assertMatchesRegularExpression('~\b' . $name . '\s*:~', $known, \sprintf('The controller has no value "%s".', $name));
        }
    }

    /**
     * @return list<string>
     */
    private function usedParentValues(): array
    {
        return ['tileUrl', 'attribution', 'scrollZoom', 'markerUrl', 'zoom', 'externalLabel'];
    }

    private static function read(string $relative): string
    {
        $path = ThemeBundleLocator::root() . $relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
