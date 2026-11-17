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
 * Values: `pins` is a JSON list of { lat, lng, title, address, zoom }. The
 * tile URL, attribution, scroll-zoom mode, marker URL and hint texts are the
 * ones of the parent and come from the theme config (Components > Maps).
 */
export default class extends LocationMapController {
    static values = {
        pins: { type: Array, default: [] },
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

        pins.forEach((pin) => {
            const point = [Number(pin.lat), Number(pin.lng)];
            points.push(point);

            const marker = L.marker(point, {
                icon,
                keyboard: true,
                title: pin.title || undefined,
            }).addTo(this.map);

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

        if (cooperative) {
            this._setupCooperativeGestures();
        }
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
            title.textContent = pin.title;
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
