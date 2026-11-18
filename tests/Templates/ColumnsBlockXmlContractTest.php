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
 * Guards the admin definition of the columns block.
 *
 * It covers what breaks silently in the admin: a block that nests itself, a
 * list of block types that drifted from the theme bundle, a shared fragment
 * that no longer exists, and settings the template does not know how to render.
 */
final class ColumnsBlockXmlContractTest extends TestCase
{
    private const NS = 'http://schemas.sulu.io/template/template';

    /**
     * Fragments every block of the theme includes, so the columns block fits in.
     */
    private const REQUIRED_FRAGMENTS = [
        'block-heading.xml',
        'block-variant.xml',
        'block-spacing.xml',
        'block-radius.xml',
        'block-surfaces.xml',
    ];

    #[Test]
    public function theBlockHasTheKeyColumns(): void
    {
        $xpath = self::xpath();

        self::assertSame('columns', trim((string) $xpath->evaluate('string(/s:template/s:key)')));
    }

    /**
     * A column never offers the columns block: Sulu would resolve it endlessly.
     */
    #[Test]
    public function aColumnDoesNotOfferTheColumnsBlock(): void
    {
        self::assertNotContains('columns', self::referencedTypes());
    }

    #[Test]
    public function theTypesOfAColumnFollowTheThemeBundle(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $themeTypes = [];
        foreach (glob($theme . '/config/templates/blocks*/*.xml') ?: [] as $file) {
            $dom = new \DOMDocument();
            $dom->load($file);
            $themeTypes[] = trim((string) (new \DOMXPath($dom))->evaluate('string(//*[local-name()="key"])'));
        }
        // The other blocks of this bundle are offered in a column as well.
        $themeTypes = array_values(array_unique([...$themeTypes, 'locations']));
        sort($themeTypes);

        $referenced = self::referencedTypes();
        sort($referenced);

        self::assertNotEmpty($themeTypes);
        self::assertSame($themeTypes, $referenced, 'The block types of a column differ from the theme bundle.');
    }

    #[Test]
    public function theSharedFragmentsExistInTheThemeBundle(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $included = [];
        foreach (self::includes() as $href) {
            self::assertStringContainsString('itech-world/sulu-tailwind-theme-bundle/config/templates/fragments/', $href);
            $included[] = basename($href);
            self::assertFileExists($theme . '/config/templates/fragments/' . basename($href));
        }

        foreach (self::REQUIRED_FRAGMENTS as $fragment) {
            self::assertContains($fragment, $included, \sprintf('Fragment %s is not included.', $fragment));
        }
    }

    /**
     * Every value an editor can choose has a rule in the template.
     */
    #[Test]
    public function everyChoiceIsKnownToTheTemplate(): void
    {
        $template = (string) file_get_contents(ThemeBundleLocator::root() . '/templates/blocks/columns/_style_default.html.twig');
        $xpath = self::xpath();

        foreach (['columns' => ['2', '3', '4'], 'columnGap' => ['none', 'sm', 'md', 'lg', 'xl']] as $property => $expected) {
            $values = [];
            foreach ($xpath->query(\sprintf('//s:property[@name="%s"]//s:param[@name="values"]/s:param/@name', $property)) ?: [] as $attribute) {
                $values[] = $attribute->nodeValue;
            }

            self::assertSame($expected, $values, \sprintf('Choices of "%s" changed.', $property));
            foreach ($values as $value) {
                self::assertStringContainsString("'" . $value . "':", $template, \sprintf('Template has no rule for %s=%s.', $property, $value));
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function referencedTypes(): array
    {
        $types = [];
        foreach (self::xpath()->query('//s:block[@name="blocks"]/s:types/s:type/@ref') ?: [] as $attribute) {
            $types[] = (string) $attribute->nodeValue;
        }

        self::assertNotEmpty($types);

        return $types;
    }

    /**
     * @return list<string>
     */
    private static function includes(): array
    {
        $hrefs = [];
        foreach (self::xpath()->query('//xi:include/@href') ?: [] as $attribute) {
            $hrefs[] = (string) $attribute->nodeValue;
        }

        return $hrefs;
    }

    private static function xpath(): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->load(ThemeBundleLocator::root() . '/config/templates/blocks/columns.xml'));

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', self::NS);
        $xpath->registerNamespace('xi', 'http://www.w3.org/2001/XInclude');

        return $xpath;
    }
}
