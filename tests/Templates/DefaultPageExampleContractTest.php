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
 * Guards the ready-to-copy "Default page" template.
 *
 * It repeats the block list of the theme bundle's default page, plus columns.
 * When the theme gets a new block, the copy would silently lack it.
 */
final class DefaultPageExampleContractTest extends TestCase
{
    private const NS = 'http://schemas.sulu.io/template/template';

    private const EXAMPLE = '/examples/pages/iw_theme_default.xml';

    #[Test]
    public function theExampleReplacesTheDefaultPageOfTheThemeBundle(): void
    {
        self::assertSame('iw_theme_default', trim((string) self::xpath(ThemeBundleLocator::root() . self::EXAMPLE)->evaluate('string(/s:template/s:key)')));
    }

    #[Test]
    public function theExampleOffersTheColumnsBlockAndTheBlocksOfTheThemeBundle(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $expected = self::blockTypes(self::xpath($theme . '/config/templates/fragments/page-blocks.xml'));
        $expected[] = 'columns';
        $expected[] = 'locations';
        sort($expected);

        $actual = self::blockTypes(self::xpath(ThemeBundleLocator::root() . self::EXAMPLE));
        sort($actual);

        self::assertSame($expected, $actual);
    }

    /**
     * The fragment paths are written for config/templates/pages/ of a project.
     */
    #[Test]
    public function theFragmentPathsFitAProjectLayout(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $hrefs = self::xpath(ThemeBundleLocator::root() . self::EXAMPLE)->query('//xi:include/@href');
        self::assertNotFalse($hrefs);
        self::assertGreaterThan(0, $hrefs->length);

        foreach ($hrefs as $href) {
            $value = (string) $href->nodeValue;
            self::assertStringStartsWith('../../../vendor/itech-world/sulu-tailwind-theme-bundle/config/templates/fragments/', $value);
            self::assertFileExists($theme . '/config/templates/fragments/' . basename($value));
        }
    }

    /**
     * @return list<string>
     */
    private static function blockTypes(\DOMXPath $xpath): array
    {
        $types = [];
        $nodes = $xpath->query('//s:block[@name="blocks"]/s:types/s:type/@ref');
        self::assertNotFalse($nodes);
        foreach ($nodes as $node) {
            $types[] = (string) $node->nodeValue;
        }
        self::assertNotEmpty($types);

        return $types;
    }

    private static function xpath(string $file): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->load($file));

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', self::NS);
        $xpath->registerNamespace('xi', 'http://www.w3.org/2001/XInclude');

        return $xpath;
    }
}
