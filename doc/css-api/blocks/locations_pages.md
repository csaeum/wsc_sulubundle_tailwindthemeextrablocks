# Block: locations_pages — CSS API

One interactive map whose pins come from pages (Sulu smart content, provider `pages`). It reuses the map of the [`locations`](locations.md) block, so its classes and the layout classes `.iw-block-locations*` apply unchanged. Every pin links to its page, and an optional button bar filters the pins by the categories of the pages.

> Conventions: strict BEM, `iw-` prefix, like the theme bundle.

## Classes added by the filter

| Class | Role |
|-------|------|
| `.iw-locations-map__filter` | Button bar inside the map (top left). Flex wrap, minimal inline look. `role="group"`. |
| `.iw-locations-map__filter-button` | One button (**All** and one per category). `aria-pressed="true"` marks the active one. |
| `.iw-location-map__popup-page` | Link to the page in the popup title (only for same-site paths). |

With **Settings > URL parameter for the category** the filter bar is not rendered; the pins are filtered on the server by the category id in the address.
