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
 * Guards the admin definition of the locations block.
 *
 * It covers what breaks silently in the admin: a pin list that can be empty,
 * a pin without a location field, a shared fragment that no longer exists and
 * settings the template does not know how to render.
 */
final class LocationsBlockXmlContractTest extends TestCase
{
    private const NS = 'http://schemas.sulu.io/template/template';

    /**
     * Fragments of the theme that make the block fit in.
     */
    private const REQUIRED_FRAGMENTS = [
        'block-heading.xml',
        'block-variant.xml',
        'block-spacing.xml',
        'block-radius.xml',
        'block-card-radius.xml',
        'block-image-radius.xml',
        'block-surfaces.xml',
    ];

    #[Test]
    public function theBlockHasTheKeyLocations(): void
    {
        self::assertSame('locations', trim((string) self::xpath()->evaluate('string(/s:template/s:key)')));
    }

    /**
     * A map without a pin shows nothing, so the editor has to add at least one.
     */
    #[Test]
    public function theBlockNeedsAtLeastOnePin(): void
    {
        $xpath = self::xpath();

        self::assertSame('1', $xpath->evaluate('string(//s:block[@name="pins"]/@minOccurs)'));
        self::assertSame('pin', $xpath->evaluate('string(//s:block[@name="pins"]/@default-type)'));
    }

    /**
     * The template reads `location` of every pin, so the field must exist and be required.
     */
    #[Test]
    public function aPinHasAMandatoryLocationField(): void
    {
        $property = self::xpath()->query('//s:block[@name="pins"]/s:types/s:type[@name="pin"]/s:properties/s:property[@name="location"]');

        self::assertNotFalse($property);
        self::assertSame(1, $property->length);
        $node = $property->item(0);
        self::assertInstanceOf(\DOMElement::class, $node);
        self::assertSame('location', $node->getAttribute('type'));
        self::assertSame('true', $node->getAttribute('mandatory'));
    }

    #[Test]
    public function theSharedFragmentsOfTheThemeAreIncluded(): void
    {
        $theme = ThemeBundleLocator::path();
        if (null === $theme) {
            self::markTestSkipped('The theme bundle is not installed.');
        }

        $included = [];
        foreach (self::xpath()->query('//xi:include/@href') ?: [] as $attribute) {
            $href = (string) $attribute->nodeValue;
            self::assertStringContainsString('itech-world/sulu-tailwind-theme-bundle/config/templates/fragments/', $href);
            self::assertFileExists($theme . '/config/templates/fragments/' . basename($href));
            $included[] = basename($href);
        }

        foreach (self::REQUIRED_FRAGMENTS as $fragment) {
            self::assertContains($fragment, $included, \sprintf('Fragment %s is not included.', $fragment));
        }
    }

    /**
     * Every value an editor can choose is known to the template.
     */
    #[Test]
    public function everyChoiceIsKnownToTheTemplate(): void
    {
        $template = (string) file_get_contents(ThemeBundleLocator::root() . '/templates/blocks/locations/_style_default.html.twig');

        $expected = ['layout' => ['map_only', 'map_with_list'], 'mapHeight' => ['sm', 'md', 'lg']];
        foreach ($expected as $property => $choices) {
            $values = [];
            foreach (self::xpath()->query(\sprintf('//s:property[@name="%s"]//s:param[@name="values"]/s:param/@name', $property)) ?: [] as $attribute) {
                $values[] = $attribute->nodeValue;
            }

            self::assertSame($choices, $values, \sprintf('Choices of "%s" changed.', $property));
            foreach ($values as $value) {
                self::assertStringContainsString("'" . $value . "'", $template, \sprintf('Template has no rule for %s=%s.', $property, $value));
            }
        }
    }

    private static function xpath(): \DOMXPath
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->load(ThemeBundleLocator::root() . '/config/templates/blocks/locations.xml'));

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', self::NS);
        $xpath->registerNamespace('xi', 'http://www.w3.org/2001/XInclude');

        return $xpath;
    }
}
