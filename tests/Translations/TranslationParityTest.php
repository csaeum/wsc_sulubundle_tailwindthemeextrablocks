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

namespace Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\Translations;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\ThemeBundleLocator;

/**
 * Guards that every label of this bundle exists in FR, EN and DE.
 *
 * A missing key does not fail anywhere: Symfony falls back to the key itself,
 * so the admin shows `wsc_sulu_tailwind_theme_extra_blocks.columns_gap` as a
 * label and nobody notices unless the admin runs in that language.
 */
final class TranslationParityTest extends TestCase
{
    private const PREFIX = 'wsc_sulu_tailwind_theme_extra_blocks.';

    private const LOCALES = ['fr', 'en', 'de'];

    /**
     * Every language carries the same keys as French, the reference.
     */
    #[Test]
    public function everyLocaleCarriesTheSameKeys(): void
    {
        $reference = array_keys(self::load('fr'));
        self::assertNotEmpty($reference);

        foreach (self::LOCALES as $locale) {
            $keys = array_keys(self::load($locale));
            self::assertSame([], array_diff($reference, $keys), \sprintf('Keys missing in "%s".', $locale));
            self::assertSame([], array_diff($keys, $reference), \sprintf('Keys only in "%s".', $locale));
        }
    }

    /**
     * No label is empty, and every key belongs to this bundle's namespace.
     */
    #[Test]
    public function labelsAreFilledAndPrefixed(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (self::load($locale) as $key => $label) {
                self::assertStringStartsWith(self::PREFIX, $key, \sprintf('Foreign key "%s" in "%s".', $key, $locale));
                self::assertNotSame('', trim($label), \sprintf('Empty label "%s" in "%s".', $key, $locale));
            }
        }
    }

    /**
     * Every key used by a block definition is translated, and no key is left unused.
     */
    #[Test]
    public function translationsMatchTheKeysUsedInTheBlocks(): void
    {
        $used = [];
        foreach (glob(ThemeBundleLocator::root() . '/config/templates/blocks/*.xml') ?: [] as $file) {
            preg_match_all('/' . preg_quote(self::PREFIX, '/') . '[a-z0-9_.]+/', (string) file_get_contents($file), $matches);
            $used = array_merge($used, $matches[0]);
        }
        $used = array_values(array_unique($used));
        $translated = array_keys(self::load('fr'));

        self::assertNotEmpty($used);
        self::assertSame([], array_values(array_diff($used, $translated)), 'Used in a block, but not translated.');
        self::assertSame([], array_values(array_diff($translated, $used)), 'Translated, but used nowhere.');
    }

    /**
     * @return array<string, string>
     */
    private static function load(string $locale): array
    {
        $file = ThemeBundleLocator::root() . '/translations/admin.' . $locale . '.json';
        self::assertFileExists($file);

        $data = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
