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

namespace Wsc\SuluBundleTailwindThemeExtraBlocks\Tests\Bundle;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Wsc\SuluBundleTailwindThemeExtraBlocks\WscSuluBundleTailwindThemeExtraBlocksBundle;

/**
 * Guards what the bundle hands over to Sulu and Twig when the container is built.
 */
final class BundleConfigurationTest extends TestCase
{
    #[Test]
    public function itRegistersTheBlockDirectoryNextToTheOriginalBlocks(): void
    {
        $builder = self::prepend(['sulu_admin', 'twig']);

        $config = $builder->getExtensionConfig('sulu_admin');
        $directories = $config[0]['templates']['block']['directories'] ?? [];

        self::assertArrayHasKey('wsc_sulu_tailwind_theme_extra_blocks', $directories);
        self::assertFileExists($directories['wsc_sulu_tailwind_theme_extra_blocks'] . '/columns.xml');
    }

    /**
     * The override must land in the namespace of the theme bundle, which is what
     * makes the original dispatcher give way.
     */
    #[Test]
    public function itOverridesTheDispatcherOfTheThemeBundle(): void
    {
        $builder = self::prepend(['sulu_admin', 'twig']);

        $paths = $builder->getExtensionConfig('twig')[0]['paths'] ?? [];

        self::assertCount(1, $paths);
        self::assertSame('ItechWorldSuluTailwindTheme', reset($paths));
        self::assertFileExists(key($paths) . '/components/_blocks.html.twig');
    }

    #[Test]
    public function itDoesNothingWithoutSuluAdminAndTwig(): void
    {
        $builder = self::prepend([]);

        self::assertSame([], $builder->getExtensionConfig('sulu_admin'));
        self::assertSame([], $builder->getExtensionConfig('twig'));
    }

    /**
     * @param list<string> $aliases Extensions that exist in the container
     */
    private static function prepend(array $aliases): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        foreach ($aliases as $alias) {
            $builder->registerExtension(new class ($alias) extends Extension {
                public function __construct(private readonly string $alias)
                {
                }

                public function getAlias(): string
                {
                    return $this->alias;
                }

                public function load(array $configs, ContainerBuilder $container): void
                {
                }
            });
        }

        $instanceof = [];
        $configurator = new ContainerConfigurator($builder, new PhpFileLoader($builder, new FileLocator()), $instanceof, __FILE__, __FILE__);

        (new WscSuluBundleTailwindThemeExtraBlocksBundle())->prependExtension($configurator, $builder);

        return $builder;
    }
}
