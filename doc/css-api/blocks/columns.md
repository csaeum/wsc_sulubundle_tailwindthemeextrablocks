# Block: columns — CSS API

Layout container that puts 2, 3 or 4 columns side by side. Every column holds a list of content blocks: any global block of the theme bundle, except the columns block itself (a column inside a column is not offered). On mobile the columns are stacked, from the `md` breakpoint they sit side by side.

The blocks inside a column are rendered by the normal block dispatcher, so they keep their own classes (`.iw-block-text`, `.iw-block-cards`, …) and their own settings. They do **not** inherit the settings of the columns block (variant, margins, paddings).

> Conventions: strict BEM, `iw-` prefix. See [`../../css-conventions.md`](https://github.com/steeven-th/SuluTailwindThemeBundle/blob/feat/3.0.0/doc/css-conventions.md) of the theme bundle.

---

## Classes

### Block + modifiers

| Class | Role |
|-------|------|
| `.iw-block-columns` | Root wrapper (inside the common block wrapper). Hook only — no visual styling. |
| `.iw-block-columns--cols-2` | Two columns from `md`. |
| `.iw-block-columns--cols-3` | Two columns from `md`, three from `lg`. |
| `.iw-block-columns--cols-4` | Two columns from `md`, four from `lg`. |
| `.iw-block-columns--gap-none` | Gap `none`, chosen in the admin (**Settings > Column gap**). |
| `.iw-block-columns--gap-sm` | Gap `sm`, chosen in the admin (**Settings > Column gap**). |
| `.iw-block-columns--gap-md` | Gap `md`, chosen in the admin (**Settings > Column gap**). |
| `.iw-block-columns--gap-lg` | Gap `lg`, chosen in the admin (**Settings > Column gap**). |
| `.iw-block-columns--gap-xl` | Gap `xl`, chosen in the admin (**Settings > Column gap**). |

### Elements

| Class | Role |
|-------|------|
| `.iw-block-columns__grid` | The CSS grid holding the columns. |
| `.iw-block-columns__column` | One column. Holds the content blocks of that column. `min-width: 0`, so wide content (tables, code) cannot push the grid out. |

---

## CSS variables

| Variable | Default | Purpose |
|----------|---------|---------|
| `--iw-block-columns-gap` | `none`: `0px`, `sm`: `1rem`, `md`: `1.5rem`, `lg`: `2.5rem`, `xl`: `4rem` | Gap between the columns and between wrapped rows. Set by the `--gap-*` choice; override it on `.iw-block-columns__grid` to use another value. |

```css
/* Wider gap for every columns block of the site */
.iw-block-columns__grid {
    --iw-block-columns-gap: 3rem;
}
```

> The admin choice is applied as a Tailwind utility on the grid, which carries the same specificity as a single class. Use a selector that is more specific, e.g. `.iw-block-columns .iw-block-columns__grid`.

---

## Limits

- **No nesting of the columns block.** It is not in the list of block types of a column.
- **Block types are a fixed list** in `config/templates/blocks/columns.xml`. A block that the theme bundle adds later has to be added there.
- **Number of columns vs. items:** the setting defines how many columns sit in a row. Editors add the columns themselves; surplus columns wrap to the next row.
- **Lateral margins of inner blocks:** an inner block set to *exterior* uses the page container (`container mx-auto`) inside its column, which never exceeds the column width. *Interior* or *none* is the better choice inside a column.
