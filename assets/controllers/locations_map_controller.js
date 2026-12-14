/*
 * This file is part of WscSuluBundleTailwindThemeExtraBlocks.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import L from 'leaflet';
import LocationMapController from '@itech-world/sulu-tailwind-theme-bundle/controllers/location_map_controller.js';

/**
 * Locations map controller - one Leaflet map with several pins.
 *
 * It extends the controller of the location block of the theme bundle and so
 * keeps what that one does: lazy init through an IntersectionObserver,
 * cooperative scroll/touch gestures with the translated hint, the themed
 * marker (SVG, theme icon or media image) and the clean-up on disconnect.
 * Only the part that knows about a single pin is replaced: `_initMap` draws a
 * marker with a popup for every pin and fits all of them into view.
 *
 * The parent methods used here (`_buildMarkerIcon`, `_setupCooperativeGestures`)
 * are not a public API of the theme bundle; LocationsMapControllerContractTest
 * fails when they disappear.
 *
 * Values: `pins` is a JSON list of { lat, lng, title, address, zoom, url?, categories? }.
 * A pin with `url` gets a link to that page in its popup. With `categoryFilter`
 * a button bar in the map shows only the pins of one category. The
 * tile URL, attribution, scroll-zoom mode, marker URL and hint texts are the
 * ones of the parent and come from the theme config (Components > Maps).
 */
export default class extends LocationMapController {
    static values = {
        pins: { type: Array, default: [] },
        categoryFilter: { type: Boolean, default: false },
        allLabel: { type: String, default: 'All' },
        filterLabel: { type: String, default: '' },
    };

    /**
     * Create the Leaflet map, tile layer, one marker per pin and gestures.
     */
    _initMap() {
        const pins = this.pinsValue.filter(
            (pin) => Number.isFinite(Number(pin.lat)) && Number.isFinite(Number(pin.lng))
        );
        if (pins.length === 0) return;

        const cooperative = this.scrollZoomValue === 'ctrl';

        // Leaflet needs a dedicated child node, like in the parent controller.
        const container = document.createElement('div');
        container.className = 'iw-location-map__canvas';
        this.element.appendChild(container);

        if (cooperative) {
            this.element.classList.add('iw-location-map--cooperative');
        }

        this.map = L.map(container, {
            scrollWheelZoom: this.scrollZoomValue !== 'never',
            dragging: true,
            touchZoom: true,
        });

        L.tileLayer(this.tileUrlValue, {
            attribution: this.attributionValue,
            maxZoom: 19,
        }).addTo(this.map);

        const icon = this._buildMarkerIcon();
        const points = [];
        this.pinMarkers = [];

        pins.forEach((pin) => {
            const point = [Number(pin.lat), Number(pin.lng)];
            points.push(point);

            const marker = L.marker(point, {
                icon,
                keyboard: true,
                title: pin.title || undefined,
            }).addTo(this.map);

            this.pinMarkers.push({ marker, categories: pin.categories || [] });

            const popup = this._buildPinPopup(pin);
            if (popup) {
                marker.bindPopup(popup, { className: 'iw-location-map__popup' });
            }
        });

        if (points.length === 1) {
            this.map.setView(points[0], Number(this.zoomValue));
        } else {
            this.map.fitBounds(points, { padding: [40, 40], maxZoom: 16 });
        }

        if (this.categoryFilterValue) {
            this._addCategoryFilter();
        }

        if (cooperative) {
            this._setupCooperativeGestures();
        }
    }

    /**
     * Add a button bar to the map that shows only the pins of one category.
     * Real buttons with aria-pressed, so keyboard and screen readers work.
     * Nothing is added when no pin has a category.
     */
    _addCategoryFilter() {
        const names = [...new Set(this.pinMarkers.flatMap((entry) => entry.categories).filter(Boolean))].sort(
            (a, b) => a.localeCompare(b)
        );
        if (names.length === 0) return;

        const bar = document.createElement('div');
        bar.className = 'iw-locations-map__filter';
        bar.setAttribute('role', 'group');
        // The bundle ships no stylesheet: a minimal inline look that works with any theme.
        // The classes stay as hooks for a project's own CSS.
        Object.assign(bar.style, {
            display: 'flex',
            flexWrap: 'wrap',
            gap: '0.25rem',
            maxWidth: 'calc(100% - 4rem)',
            margin: '0.5rem',
        });
        if (this.filterLabelValue) bar.setAttribute('aria-label', this.filterLabelValue);

        const buttons = [];
        const select = (selected) => {
            this.pinMarkers.forEach(({ marker, categories }) => {
                const visible = selected === null || categories.includes(selected);
                if (visible) {
                    marker.addTo(this.map);
                } else {
                    marker.remove();
                }
            });
            buttons.forEach(({ button, name }) => {
                const pressed = name === selected;
                button.setAttribute('aria-pressed', String(pressed));
                button.style.background = pressed ? '#1f2937' : '#ffffff';
                button.style.color = pressed ? '#ffffff' : '#1f2937';
            });
        };

        [null, ...names].forEach((name) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'iw-locations-map__filter-button';
            button.textContent = name === null ? this.allLabelValue : name;
            Object.assign(button.style, {
                padding: '0.25rem 0.75rem',
                border: '1px solid #1f2937',
                borderRadius: '9999px',
                font: 'inherit',
                fontSize: '0.875rem',
                cursor: 'pointer',
            });
            button.addEventListener('click', () => select(name));
            buttons.push({ button, name });
            bar.appendChild(button);
        });

        // Keep clicks and wheel on the buttons away from the map
        L.DomEvent.disableClickPropagation(bar);
        L.DomEvent.disableScrollPropagation(bar);

        const Control = L.Control.extend({
            onAdd: () => bar,
        });
        new Control({ position: 'topleft' }).addTo(this.map);
        select(null);
    }

    /**
     * Build the popup DOM of one pin (title, address, external link) with safe
     * text nodes. Same markup and classes as the popup of the location block,
     * so the theme's popup styles apply.
     *
     * @param {{lat: number, lng: number, title?: string, address?: string, zoom?: number}} pin
     * @returns {HTMLElement|null} Popup content, or null when nothing to show
     */
    _buildPinPopup(pin) {
        const zoom = Number(pin.zoom) || 15;
        const externalUrl = `https://www.openstreetmap.org/?mlat=${pin.lat}&mlon=${pin.lng}#map=${zoom}/${pin.lat}/${pin.lng}`;

        const content = document.createElement('div');
        content.className = 'iw-location-map__popup-content';

        if (pin.title) {
            const title = document.createElement('strong');
            title.className = 'iw-location-map__popup-title';
            // Only same-site paths become a link: a page URL from Sulu's routing starts with one slash
            if (pin.url && pin.url.startsWith('/') && !pin.url.startsWith('//')) {
                const page = document.createElement('a');
                page.className = 'iw-location-map__popup-link iw-location-map__popup-page';
                page.href = pin.url;
                page.textContent = pin.title;
                title.appendChild(page);
            } else {
                title.textContent = pin.title;
            }
            content.appendChild(title);
        }

        if (pin.address) {
            const address = document.createElement('p');
            address.className = 'iw-location-map__popup-address';
            address.textContent = pin.address;
            content.appendChild(address);
        }

        if (this.externalLabelValue) {
            const link = document.createElement('a');
            link.className = 'iw-location-map__popup-link';
            link.href = externalUrl;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = `${this.externalLabelValue} ↗`;
            content.appendChild(link);
        }

        return content;
    }
}
