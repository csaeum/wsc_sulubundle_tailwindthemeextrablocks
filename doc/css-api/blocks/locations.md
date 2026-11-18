# Block: locations — CSS API

One interactive map with several pins. It is the counterpart of the theme's `location` block, which shows a single pin. Every pin is a Sulu location field (title, address, coordinates); the map fits all pins into view, a single pin keeps its own zoom level. Optionally the pins are also listed next to the map.

The map itself is the Leaflet map of the theme bundle: it uses its tile provider, scroll-zoom mode, marker (SVG, theme icon or media image) and consent handling (**Components > Maps** in the theme settings). Its classes (`.iw-location-map`, `.iw-location-map__marker`, `.iw-location-map__popup-*`, …) are documented in the [location block](https://github.com/steeven-th/SuluTailwindThemeBundle/blob/feat/3.0.0/doc/css-api/blocks/location.md) of the theme bundle and apply here unchanged.

> Conventions: strict BEM, `iw-` prefix. See [`../../css-conventions.md`](https://github.com/steeven-th/SuluTailwindThemeBundle/blob/feat/3.0.0/doc/css-conventions.md) of the theme bundle.

---

## Classes

### Block + modifiers

| Class | Role |
|-------|------|
| `.iw-block-locations` | Root wrapper (inside the common block wrapper). Hook only — no visual styling. |
| `.iw-block-locations--map-only` | Layout **Map only** (**Settings > Layout**). |
| `.iw-block-locations--map-with-list` | Layout **Map with pin list**: map on two thirds from `lg`, the list on the remaining third, stacked below `lg`. |
| `.iw-block-locations--height-sm` | Map height `sm` (300 px, 350 px from `md`), **Settings > Map height**. |
| `.iw-block-locations--height-md` | Map height `md` (400 px, 500 px from `md`), **Settings > Map height**. |
| `.iw-block-locations--height-lg` | Map height `lg` (500 px, 650 px from `md`), **Settings > Map height**. |

### Elements

| Class | Role |
|-------|------|
| `.iw-block-locations__layout` | Grid of the layout *Map with pin list*. |
| `.iw-block-locations__map-col` | Column holding the map in the layout *Map with pin list*. `min-width: 0`. |
| `.iw-block-locations__map-wrap` | Rounded frame around the map (**Settings > Image radius**). `overflow: hidden`. |
| `.iw-block-locations__map` | The map element; carries the height utilities. |
| `.iw-block-locations__list` | The list of pins (`ul`), only in the layout *Map with pin list*. |
| `.iw-block-locations__item` | One pin of the list (`li`), card radius from **Settings > Card radius**. |
| `.iw-block-locations__item-title` | Title of the pin. |
| `.iw-block-locations__item-address` | Formatted address of the pin; line breaks are kept. |
| `.iw-block-locations__item-link` | Link "Open in maps" to OpenStreetMap. |

---

## CSS variables

The block defines no variables of its own. The look of the marker and the popup is set with the variables of the theme's map, e.g. `--iw-location-map-marker-color`, and applies to every pin.

---

## Limits

- **A pin needs coordinates.** A pin without latitude and longitude is skipped. Without any valid pin the block renders nothing.
- **Zoom:** with several pins the map fits them all (maximum zoom 16); the zoom level of a pin only counts when there is exactly one.
- **Popup and list link** point to OpenStreetMap, like the location block.
- **Consent:** the map is shown after the visitor agrees to the tile service, exactly as with the location block. The pin list is content and stays visible.
- **Needs the asset package** `@wsc/sulubundle-tailwindthemeextrablocks` (Stimulus controller `wsc-locations-map`), see the README.
- **Inside a column:** `locations` is offered in the columns block and can be placed in a column.
