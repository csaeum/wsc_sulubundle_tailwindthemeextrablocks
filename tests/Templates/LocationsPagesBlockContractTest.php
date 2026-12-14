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
 * Guards the block "locations_pages": pins from pages (smart content).
 *
 * The template reads the properties the XML asks smart content for, so both
 * sides have to agree. The dispatcher has to know the block and the map has to
 * get the pin data the controller expects.
 */
final class LocationsPagesBlockContractTest extends TestCase
{
    private const NS = 'http://schemas.sulu.io/template/template';

    private const TEMPLATE = '/templates/blocks/locations_pages/_style_default.html.twig';

    #[Test]
    public function theBlockHasTheKeyLocationsPages(): void
    {
        self::assertSame('locations_pages', trim((string) self::xpath()->evaluate('string(/s:template/s:key)')));
    }

    #[Test]
    public function thePagesComeFromSmartContentWithThePagesProvider(): void
    {
        $xpath = self::xpath();

        self::assertSame('smart_content', $xpath->evaluate('string(//s:property[@name="pages"]/@type)'));
        self::assertSame('true', $xpath->evaluate('string(//s:property[@name="pages"]/@mandatory)'));
        self::assertSame('pages', $xpath->evaluate('string(//s:property[@name="pages"]//s:param[@name="provider"]/@value)'));
    }

    /**
     * Every property the template reads from a page is requested from smart content.
     */
    #[Test]
    public function theTemplateReadsOnlyWhatTheXmlRequests(): void
    {
        $requested = [];
        foreach (self::xpath()->query('//s:property[@name="pages"]//s:param[@name="properties"]/s:param/@name') ?: [] as $attribute) {
            $requested[] = $attribute->nodeValue;
        }

        self::assertSame(['title', 'url', 'location', 'excerptCategories'], $requested);

        $template = (string) file_get_contents(ThemeBundleLocator::root() . self::TEMPLATE);
        foreach ($requested as $name) {
            self::assertStringContainsString('page.' . $name, $template, \sprintf('The template does not read "%s".', $name));
        }
    }

    #[Test]
    public function theDispatcherKnowsTheTemplate(): void
    {
        $dispatcher = (string) file_get_contents(ThemeBundleLocator::root() . '/templates-override/components/_blocks.html.twig');

        $found = preg_match("~'locations_pages': '@WscSuluBundleTailwindThemeExtraBlocks/([^']+)'~", $dispatcher, $match);

        self::assertSame(1, $found);
        self::assertFileExists(ThemeBundleLocator::root() . '/templates/' . $match[1]);
    }

    /**
     * The popup builds a link from the pin url, so the template must pass it
     * together with the categories the filter works on.
     */
    #[Test]
    public function thePinsCarryUrlAndCategories(): void
    {
        $template = (string) file_get_contents(ThemeBundleLocator::root() . self::TEMPLATE);

        self::assertStringContainsString('url: pageUrl', $template);
        self::assertStringContainsString("pageUrl starts with '/'", $template);
        self::assertStringContainsString('categories: categoryNames', $template);
        self::assertStringContainsString("'locations_filter_all'", (string) file_get_contents(ThemeBundleLocator::root() . '/templates/components/_locations_map.html.twig') . "'locations_filter_all'");
    }

    /**
     * Texts of the admin and of the filter exist in every language.
     */
    /**
     * The URL parameter name is limited, the value is only compared and never printed.
     */
    #[Test]
    public function theCategoryParameterIsLimitedAndNeverPrinted(): void
    {
        $template = (string) file_get_contents(ThemeBundleLocator::root() . self::TEMPLATE);

        self::assertSame('text_line', self::xpath()->evaluate('string(//s:property[@name="categoryParam"]/@type)'));
        self::assertStringContainsString("matches '/^[a-z_]+\$/'", $template);
        self::assertStringNotContainsString('{{ requested', $template);
        self::assertStringContainsString('paramName is empty', $template);
    }

    #[Test]
    public function theTextsExistInEveryLanguage(): void
    {
        foreach (['de', 'en', 'fr'] as $language) {
            $admin = json_decode((string) file_get_contents(ThemeBundleLocator::root() . "/translations/admin.$language.json"), true, 512, \JSON_THROW_ON_ERROR);
            $messages = json_decode((string) file_get_contents(ThemeBundleLocator::root() . "/translations/messages.$language.json"), true, 512, \JSON_THROW_ON_ERROR);

            foreach (['block.locations_pages', 'pages_source', 'pages_source_info', 'locations_category_filter', 'locations_category_param', 'locations_category_param_info'] as $key) {
                self::assertArrayHasKey('wsc_sulu_tailwind_theme_extra_blocks.' . $key, $admin, "admin.$language: $key");
            }
            foreach (['locations_filter_all', 'locations_filter_label'] as $key) {
                self::assertArrayHasKey('wsc_sulu_tailwind_theme_extra_blocks.' . $key, $messages, "messages.$language: $key");
            }
        }
    }

    private static function xpath(): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->load(ThemeBundleLocator::root() . '/config/templates/blocks/locations_pages.xml'));

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', self::NS);

        return $xpath;
    }
}
