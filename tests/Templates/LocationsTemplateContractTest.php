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

namespace Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\Templates;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\ThemeBundleLocator;

/**
 * Guards the Twig side of the locations block and its public CSS API.
 *
 * The templates are checked as text: rendering them needs the whole theme
 * bundle, and what matters here are the contracts a refactoring breaks by accident.
 */
final class LocationsTemplateContractTest extends TestCase
{
    private const TEMPLATE = '/templates/blocks/locations/_style_default.html.twig';

    private const MAP = '/templates/components/_locations_map.html.twig';

    private const DISPATCHER = '/templates-override/components/_blocks.html.twig';

    private const DOC = '/doc/css-api/blocks/locations.md';

    #[Test]
    public function theTemplateUsesTheWrapperOfTheThemeBundle(): void
    {
        self::assertStringContainsString(
            "{% extends '@ItechWorldSuluTailwindTheme/blocks/common/_block_wrapper.html.twig' %}",
            self::read(self::TEMPLATE)
        );
    }

    /**
     * The block template includes the map component, which has to exist.
     */
    #[Test]
    public function theTemplateIncludesTheMapComponent(): void
    {
        self::assertStringContainsString(
            "@WscSuluBundleTailwindThemeExtraBlocks/components/_locations_map.html.twig",
            self::read(self::TEMPLATE)
        );
        self::assertFileExists(ThemeBundleLocator::root() . self::MAP);
    }

    /**
     * The dispatcher override sends `locations` to a template that exists.
     */
    #[Test]
    public function theDispatcherKnowsTheLocationsTemplate(): void
    {
        $found = preg_match("~'locations': '@WscSuluBundleTailwindThemeExtraBlocks/([^']+)'~", self::read(self::DISPATCHER), $match);

        self::assertSame(1, $found);
        self::assertArrayHasKey(1, $match);
        self::assertFileExists(ThemeBundleLocator::root() . '/templates/' . $match[1]);
    }

    /**
     * The tile presets are a copy of the theme's table. When the theme changes
     * a URL or adds a provider, the copy would silently show other tiles.
     */
    #[Test]
    public function theTilePresetsMatchTheThemeBundle(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $pattern = "~'(osm|carto_[a-z]+)': \\{ url: '([^']+)'~";
        $own = self::presets(self::read(self::MAP), $pattern);
        $original = self::presets((string) file_get_contents($theme . '/templates/components/_location_map.html.twig'), $pattern);

        self::assertNotEmpty($original, 'The theme bundle has no tile presets any more.');
        self::assertSame($original, $own, 'The tile presets differ from the theme bundle.');
    }

    /**
     * The map component takes its settings from the theme (Components > Maps)
     * instead of defining its own.
     */
    #[Test]
    public function theMapUsesTheThemeSettings(): void
    {
        $map = self::read(self::MAP);

        foreach (['mapsTileProvider', 'mapsCustomTileUrl', 'mapsCustomAttribution', 'mapsScrollZoom', 'mapsMarkerMedia', 'mapsMarkerIcon'] as $setting) {
            self::assertStringContainsString('components_' . $setting, $map, \sprintf('Setting %s of the theme is not used.', $setting));
        }
        self::assertStringContainsString('iw_sulu_tailwind_theme_consent_mode()', $map);
        self::assertStringContainsString('_consent_placeholder.html.twig', $map);
    }

    /**
     * Template and CSS API documentation say the same thing.
     */
    #[Test]
    public function theCssApiDocumentsEveryClassOfTheTemplate(): void
    {
        $doc = self::read(self::DOC);
        $classes = [
            'iw-block-locations',
            'iw-block-locations--map-only',
            'iw-block-locations--map-with-list',
            'iw-block-locations__map-wrap',
            'iw-block-locations__map',
            'iw-block-locations__map-col',
            'iw-block-locations__layout',
            'iw-block-locations__list',
            'iw-block-locations__item',
            'iw-block-locations__item-title',
            'iw-block-locations__item-address',
            'iw-block-locations__item-link',
        ];
        foreach (['sm', 'md', 'lg'] as $height) {
            $classes[] = 'iw-block-locations--height-' . $height;
        }

        $template = self::read(self::TEMPLATE);
        foreach ($classes as $class) {
            self::assertStringContainsString('.' . $class, $doc, \sprintf('.%s is not documented.', $class));
        }
        foreach (['iw-block-locations__map-wrap', 'iw-block-locations__map-col', 'iw-block-locations__layout', 'iw-block-locations__list', 'iw-block-locations__item-title', 'iw-block-locations__item-address', 'iw-block-locations__item-link'] as $class) {
            self::assertStringContainsString($class, $template, \sprintf('%s is documented but not in the template.', $class));
        }
    }

    /**
     * Shopware syntax and Bootstrap classes do not belong in a Sulu bundle.
     */
    #[Test]
    public function theTemplatesStayWithinSuluAndTailwind(): void
    {
        foreach ([self::TEMPLATE, self::MAP, self::DISPATCHER] as $file) {
            $content = self::read($file);
            self::assertStringNotContainsString('sw_extends', $content);
            self::assertDoesNotMatchRegularExpression('~class="[^"]*\b(col-md-\d|btn-primary|row)\b~', $content);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function presets(string $source, string $pattern): array
    {
        preg_match_all($pattern, $source, $matches, \PREG_SET_ORDER);

        $presets = [];
        foreach ($matches as $match) {
            $presets[$match[1]] = $match[2];
        }
        ksort($presets);

        return $presets;
    }

    private static function read(string $relative): string
    {
        $path = ThemeBundleLocator::root() . $relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
