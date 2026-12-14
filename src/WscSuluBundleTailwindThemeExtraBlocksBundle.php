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

namespace Wsc\SuluBundleTailwindThemeExtraBlocks;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Zusatzblöcke für das Sulu Tailwind Theme Bundle (itech-world).
 *
 * Das Bundle registriert ein eigenes Block-Verzeichnis bei Sulu, sodass die
 * Blöcke neben den Original-Blöcken geladen werden, ohne diese zu überschreiben.
 */
class WscSuluBundleTailwindThemeExtraBlocksBundle extends AbstractBundle
{
    /**
     * Prepends the Sulu admin and Twig configuration of this bundle.
     */
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($builder->hasExtension('sulu_admin')) {
            // Register the additional global block types next to the original ones.
            $builder->prependExtensionConfig('sulu_admin', [
                'templates' => [
                    'block' => [
                        'directories' => [
                            'wsc_sulu_tailwind_theme_extra_blocks' => __DIR__ . '/../config/templates/blocks',
                        ],
                    ],
                ],
            ]);
        }

        if ($builder->hasExtension('twig')) {
            // Replaces the block dispatcher of the theme bundle with one that also
            // knows the blocks of this bundle. Paths configured here win over the
            // templates of the bundles, see templates-override/.
            $builder->prependExtensionConfig('twig', [
                'paths' => [
                    __DIR__ . '/../templates-override' => 'ItechWorldSuluTailwindTheme',
                ],
            ]);
        }
    }

    /**
     * Loads the service definitions of this bundle.
     *
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        // Services are added together with the first block (step 3).
    }
}
