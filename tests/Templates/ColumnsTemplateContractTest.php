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
 * Guards the Twig side of the columns block and its public CSS API.
 *
 * The templates are checked as text: rendering them needs the whole theme
 * bundle, and what matters here are the contracts a refactoring breaks by accident.
 */
final class ColumnsTemplateContractTest extends TestCase
{
    private const TEMPLATE = '/templates/blocks/columns/_style_default.html.twig';

    private const DISPATCHER = '/templates-override/components/_blocks.html.twig';

    private const DOC = '/doc/css-api/blocks/columns.md';

    #[Test]
    public function theTemplateUsesTheWrapperOfTheThemeBundle(): void
    {
        self::assertStringContainsString(
            "{% extends '@ItechWorldSuluTailwindTheme/blocks/common/_block_wrapper.html.twig' %}",
            self::read(self::TEMPLATE)
        );
    }

    #[Test]
    public function theTemplateEmitsTheBemHooks(): void
    {
        $template = self::read(self::TEMPLATE);

        foreach (['iw-block-columns ', 'iw-block-columns--cols-', 'iw-block-columns--gap-', 'iw-block-columns__grid', 'iw-block-columns__column'] as $hook) {
            self::assertStringContainsString($hook, $template);
        }
    }

    /**
     * The blocks of a column must not inherit the settings of the columns block.
     */
    #[Test]
    public function theBlocksOfAColumnGetAnIsolatedContext(): void
    {
        $template = self::read(self::TEMPLATE);

        self::assertMatchesRegularExpression(
            "~include '@ItechWorldSuluTailwindTheme/components/_blocks\\.html\\.twig' with \\{.*\\} only %\\}~s",
            $template
        );
    }

    /**
     * The dispatcher override sends `columns` to a template that exists.
     */
    #[Test]
    public function theDispatcherKnowsTheColumnsTemplate(): void
    {
        $dispatcher = self::read(self::DISPATCHER);

        $found = preg_match("~'columns': '@WscSuluBundleTailwindThemeExtraBlocks/([^']+)'~", $dispatcher, $match);

        self::assertSame(1, $found);
        self::assertArrayHasKey(1, $match);
        self::assertFileExists(ThemeBundleLocator::root() . '/templates/' . $match[1]);
    }

    /**
     * Every other block type still goes through the resolver of the theme bundle.
     */
    #[Test]
    public function theDispatcherKeepsTheOriginalPathForOtherBlocks(): void
    {
        self::assertStringContainsString('iw_sulu_tailwind_theme_block_template(', self::read(self::DISPATCHER));
    }

    /**
     * Template and CSS API documentation say the same thing.
     */
    #[Test]
    public function theCssApiDocumentsEveryClassOfTheTemplate(): void
    {
        $doc = self::read(self::DOC);
        $classes = ['iw-block-columns', 'iw-block-columns__grid', 'iw-block-columns__column'];
        foreach (['2', '3', '4'] as $count) {
            $classes[] = 'iw-block-columns--cols-' . $count;
        }
        foreach (['none', 'sm', 'md', 'lg', 'xl'] as $gap) {
            $classes[] = 'iw-block-columns--gap-' . $gap;
        }

        foreach ($classes as $class) {
            self::assertStringContainsString('.' . $class, $doc, \sprintf('.%s is not documented.', $class));
        }
        self::assertStringContainsString('--iw-block-columns-gap', $doc);
        self::assertStringContainsString('--iw-block-columns-gap', self::read(self::TEMPLATE));
    }

    /**
     * Shopware syntax and Bootstrap classes do not belong in a Sulu bundle.
     */
    #[Test]
    public function theTemplatesStayWithinSuluAndTailwind(): void
    {
        foreach ([self::TEMPLATE, self::DISPATCHER] as $file) {
            $content = self::read($file);
            self::assertStringNotContainsString('sw_extends', $content);
            self::assertDoesNotMatchRegularExpression('~class="[^"]*\b(col-md-\d|btn-primary|row)\b~', $content);
        }
    }

    private static function read(string $relative): string
    {
        $path = ThemeBundleLocator::root() . $relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
