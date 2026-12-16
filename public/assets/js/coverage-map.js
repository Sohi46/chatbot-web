/**
 * Coverage Map — Leaflet + OpenStreetMap (landing page)
 */
(function initCoverageMap() {
    const TL = window.TeleportLeaflet;
    const mapEl = document.getElementById('coverageMap');
    const dataEl = document.getElementById('coverageData');
    if (!mapEl || !dataEl || !TL || typeof L === 'undefined') {
        return;
    }

    let areas = [];
    try {
        areas = JSON.parse(dataEl.textContent || '[]');
    } catch {
        return;
    }

    if (!areas.length) {
        mapEl.innerHTML = '<div class="coverage-map-empty">Data area layanan belum tersedia.</div>';
        return;
    }

    const map = TL.createMap(mapEl, { scrollWheelZoom: false });
    map.setView(TL.defaultCenter(), 5);

    const markers = {};
    const bounds = L.latLngBounds();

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
        return `
            <div class="coverage-pin" style="--pin-color:${color};--pin-ring:${ring}">
                <span></span>
            </div>`;
    };

    areas.forEach((area) => {
        const latLng = [area.lat, area.lng];
        bounds.extend(latLng);

        const color = areaColor(area);
        const icon = L.divIcon({
            className: 'coverage-marker',
            html: iconHtml(area),
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -16],
        });

        const marker = L.marker(latLng, { icon }).addTo(map);
        const statusLabel = area.status === 'active' ? 'Layanan aktif' : 'Segera hadir';
        const statusClass = area.status === 'active' ? 'active' : 'soon';
        const radiusKm = areaRadiusM(area) / 1000;

        marker.bindPopup(`
            <div class="coverage-popup">
                <strong>${area.nama}</strong>
                <span class="coverage-popup-badge ${statusClass}">${statusLabel}</span>
                ${area.status === 'active' ? `<small>Cakupan ~${radiusKm} km</small>` : ''}
            </div>
        `);

        if (area.status === 'active') {
            L.circle(latLng, {
                radius: areaRadiusM(area),
                color,
                fillColor: color,
                fillOpacity: 0.1,
                weight: 1.2,
                opacity: 0.45,
            }).addTo(map);
        }

        markers[area.id] = marker;
    });

    if (bounds.isValid()) {
        map.fitBounds(bounds.pad(0.15), { maxZoom: 11, animate: false });
    }

    const list = document.getElementById('coverageList');
    if (list) {
        list.querySelectorAll('[data-coverage-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-coverage-id');
                const marker = markers[id];
                if (!marker) {
                    return;
                }

                list.querySelectorAll('.coverage-item').forEach((el) => el.classList.remove('selected'));
                btn.classList.add('selected');

                const { lat, lng } = marker.getLatLng();
                map.flyTo([lat, lng], 11, { duration: 1.2 });
                marker.openPopup();
            });
        });
    }

    mapEl.addEventListener('mouseenter', () => map.scrollWheelZoom.enable());
    mapEl.addEventListener('mouseleave', () => map.scrollWheelZoom.disable());

    setTimeout(() => map.invalidateSize(), 200);
    window.addEventListener('resize', () => map.invalidateSize());
})();
