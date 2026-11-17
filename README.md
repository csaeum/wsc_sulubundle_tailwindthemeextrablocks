# WSC Sulu Bundle – Tailwind Theme Extra Blocks

Additional content blocks for
[`itech-world/sulu-tailwind-theme-bundle`](https://github.com/steeven-th/SuluTailwindThemeBundle)
(Sulu CMS 3.x). This is **not a fork**: the original bundle stays untouched, this
bundle depends on it and registers extra block types next to the original ones
via `sulu_admin.templates.block.directories`.

> Status: work in progress. The bundle skeleton exists, the first block
> (`columns`) is under construction.

## Requirements

- Sulu CMS >= 3.0
- PHP >= 8.2
- Tailwind CSS >= 4.0, Webpack Encore, Doctrine ORM >= 3.0
- `itech-world/sulu-tailwind-theme-bundle` (branch `feat/3.0.0` until 3.0.0 is released)

## Installation

1. Add the VCS repository of the theme bundle to your project `composer.json`
   (needed only until 3.0.0 is released) and require this bundle:

   ```bash
   composer require wsc/sulubundle-tailwindthemeextrablocks
   ```

2. Register the bundle in `config/bundles.php`, after the theme bundle:

   ```php
   Wsc\SuluBundleTailwindThemeExtraBlocks\WscSuluBundleTailwindThemeExtraBlocksBundle::class => ['all' => true],
   ```

3. Let Tailwind scan the templates of this bundle, in your main CSS file
   (next to the `@source` line of the theme bundle):

   ```css
   @source "../../vendor/wsc/sulubundle-tailwindthemeextrablocks/templates";
   ```

4. Build the assets and clear the cache:

   ```bash
   npm run build
   bin/console cache:clear
   ```

5. Offer the block on your pages (see "Using the columns block in the Default page").

## Columns block

A layout container with 2, 3 or 4 columns (stacked on mobile). Every column
takes **any global block of the theme bundle**, except the columns block itself:
a column inside a column is deliberately not offered.

Limits worth knowing:

- The block types a column offers are listed in `config/templates/blocks/columns.xml`.
  When the theme bundle gets a new block, it has to be added there.
- The block shares the theme bundle's settings fragments through a relative
  `xi:include` into `vendor/itech-world/`. With a composer **path repository**
  use `"options": {"symlink": false}`, otherwise the path does not resolve.

## Using the columns block in the Default page

The page template "Default page" of the theme bundle lists its blocks in the
theme bundle, which this bundle cannot extend. Copy the ready-made template into
your project once:

```bash
mkdir -p config/templates/pages
cp vendor/wsc/sulubundle-tailwindthemeextrablocks/examples/pages/iw_theme_default.xml config/templates/pages/
bin/adminconsole cache:clear
```

A template of the project wins over the one of the theme bundle (same key
`iw_theme_default`), so "Default page" now offers **Columns** next to all other
blocks. For your own page templates add `<type ref="columns"/>` to their block list.

> Why not automatically? Sulu builds the admin form of a page from the template
> and its JSON schema. When a bundle registers a second file with the key of an
> existing template, the two disagree and the form does not load.
> When the theme bundle gets a new block or changes its default page, update your copy.

## Structure

| Directory | Content |
|-----------|---------|
| `src/` | Bundle class |
| `config/templates/blocks/` | Block definitions (Sulu XML), registered with the admin |
| `templates/` | Twig templates of the blocks |
| `examples/` | Ready-to-copy page template with the columns block |
| `templates-override/` | Replaces the block dispatcher of the theme bundle so it also renders the blocks of this bundle |
| `translations/` | Admin translations (FR, EN, DE) |
| `assets/` | Frontend assets |
| `doc/css-api/blocks/` | CSS API documentation per block |
| `tests/` | PHPUnit tests |

## License

MIT, see [LICENSE](LICENSE).
