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

5. Offer the block in your page templates with
   `<type ref="columns"/>` (available once the columns block is implemented).

## Structure

| Directory | Content |
|-----------|---------|
| `src/` | Bundle class |
| `config/templates/blocks/` | Block definitions (Sulu XML), registered with the admin |
| `templates/` | Twig templates of the blocks |
| `translations/` | Admin translations (FR, EN, DE) |
| `assets/` | Frontend assets |
| `doc/css-api/blocks/` | CSS API documentation per block |
| `tests/` | PHPUnit tests |

## License

MIT, see [LICENSE](LICENSE).
