/**
 * Admin Area Layanan — preview cakupan + pilih koordinat (Leaflet OSM)
 */
(function () {
    const TL = window.TeleportLeaflet;
    if (!TL || typeof L === 'undefined') {
        return;
    }

    const dataEl = document.getElementById('adminCoverageData');
    let areas = [];
    if (dataEl) {
        try {
            areas = JSON.parse(dataEl.textContent || '[]');
        } catch {
            areas = [];
        }
    }

    function areaColor(area) {
        if (area.warna) {
            return area.warna;
        }
        return area.status === 'active' ? '#10B981' : '#94A3B8';
    }

    function areaRadiusM(area) {
        const km = parseFloat(area.jarak_km);
        return (Number.isFinite(km) && km > 0 ? km : 8) * 1000;
    }

    function hexToRgba(hex, alpha) {
        const h = (hex || '#10B981').replace('#', '');
        if (h.length !== 6) {
            return `rgba(16,185,129,${alpha})`;
        }
        const r = parseInt(h.slice(0, 2), 16);
        const g = parseInt(h.slice(2, 4), 16);
        const b = parseInt(h.slice(4, 6), 16);
        return `rgba(${r},${g},${b},${alpha})`;
    }

    const iconHtml = (area) => {
        const color = areaColor(area);
        const ring = hexToRgba(color, 0.25);
        return `<div class="coverage-pin" style="--pin-color:${color};--pin-ring:${ring}"><span></span></div>`;
    };

    function markerIcon(area) {
        return L.divIcon({
            className: 'coverage-marker',
            html: iconHtml(area),
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -16],
        });
    }

    function addAreaMarkers(map, list, bounds) {
        list.forEach((area) => {
            if (area.status !== 'active') {
                return;
            }

            const latLng = [area.lat, area.lng];
            bounds.extend(latLng);
            const color = areaColor(area);
            const marker = L.marker(latLng, { icon: markerIcon(area) }).addTo(map);
            const radiusKm = areaRadiusM(area) / 1000;
            marker.bindPopup(`<strong>${area.nama}</strong><br><span class="coverage-popup-badge active">Layanan aktif</span><br><small>Cakupan ~${radiusKm} km</small>`);

            L.circle(latLng, {
                radius: areaRadiusM(area),
                color,
                fillColor: color,
                fillOpacity: 0.1,
                weight: 1.2,
                opacity: 0.45,
            }).addTo(map);
        });
    }

    function fitAreas(map, bounds) {
        if (bounds.isValid()) {
            map.fitBounds(bounds.pad(0.15), { maxZoom: 11, animate: false });
        } else {
            map.setView(TL.defaultCenter(), 5);
        }
    }

    const previewEl = document.getElementById('adminCoverageMap');
    if (previewEl) {
        const map = TL.createMap(previewEl, { scrollWheelZoom: false });
        const bounds = L.latLngBounds();
        if (areas.length) {
            addAreaMarkers(map, areas, bounds);
        }
        fitAreas(map, bounds);
        previewEl.addEventListener('mouseenter', () => map.scrollWheelZoom.enable());
        previewEl.addEventListener('mouseleave', () => map.scrollWheelZoom.disable());
        setTimeout(() => map.invalidateSize(), 250);
    }

    function initPicker(mapEl, latInput, lngInput) {
        if (!mapEl || !latInput || !lngInput) {
            return null;
        }

        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        const hasPoint = Number.isFinite(lat) && Number.isFinite(lng);
        const map = TL.createMap(mapEl);
        map.setView(hasPoint ? [lat, lng] : [-6.2, 106.8], hasPoint ? 10 : 6);

        let marker = null;

        function setPoint(newLat, newLng, zoom) {
            latInput.value = newLat.toFixed(7);
            lngInput.value = newLng.toFixed(7);
            if (marker) {
                map.removeLayer(marker);
            }
            marker = L.marker([newLat, newLng]).addTo(map);
            if (zoom) {
                map.setView([newLat, newLng], zoom);
            }
        }

        if (hasPoint) {
            setPoint(lat, lng);
        }

        map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng, 12));

        return { map, setPoint };
    }

    const addPicker = initPicker(
        document.getElementById('adminAreaPickMap'),
        document.querySelector('#form-tambah-area input[name="latitude"]'),
        document.querySelector('#form-tambah-area input[name="longitude"]')
    );

    const editPicker = initPicker(
        document.getElementById('adminAreaEditPickMap'),
        document.getElementById('area-lat'),
        document.getElementById('area-lng')
    );

    window.syncAdminAreaEditMap = function (lat, lng) {
        if (!editPicker) {
            return;
        }
        const la = parseFloat(lat);
        const ln = parseFloat(lng);
        if (Number.isFinite(la) && Number.isFinite(ln)) {
            editPicker.setPoint(la, ln, 10);
            setTimeout(() => editPicker.map.invalidateSize(), 150);
        }
    };

    if (addPicker) {
        setTimeout(() => addPicker.map.invalidateSize(), 250);
    }
    if (editPicker) {
        setTimeout(() => editPicker.map.invalidateSize(), 250);
    }
})();
