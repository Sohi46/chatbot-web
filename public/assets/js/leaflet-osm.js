/**
 * Leaflet + OpenStreetMap — tile layer bersama untuk peta Teleport
 */
(function (global) {
    const OSM_TILE = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    const OSM_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

    function addOsmLayer(map, options) {
        if (typeof L === 'undefined' || !map) {
            return null;
        }
        return L.tileLayer(OSM_TILE, Object.assign({
            maxZoom: 19,
            attribution: OSM_ATTR,
        }, options || {})).addTo(map);
    }

    function defaultCenter() {
        return [-2.5, 118.0];
    }

    function createMap(el, options) {
        if (typeof L === 'undefined' || !el) {
            return null;
        }
        const map = L.map(el, Object.assign({
            scrollWheelZoom: true,
            zoomControl: true,
            attributionControl: true,
        }, options || {}));
        addOsmLayer(map);
        return map;
    }

    global.TeleportLeaflet = {
        OSM_TILE,
        OSM_ATTR,
        addOsmLayer,
        createMap,
        defaultCenter,
    };
}(window));
