(function () {
    'use strict';

    const cfg = window.OrderFormConfig || {};
    const packages = Array.isArray(cfg.packages) ? cfg.packages : [];
    const ppnPersen = cfg.ppnPersen || 11;

    const form = document.getElementById('orderForm');
    if (!form) return;

    const JENIS_LAYANAN = 'fiber_optic';

    const paketGrid = document.getElementById('paketGrid');
    const paketEmpty = document.getElementById('paketEmpty');
    const paketSummary = document.getElementById('paketSummary');
    const paketSlugInput = document.getElementById('paketSlug');
    const paketIdInput = document.getElementById('paketInternetId');
    const kodePromoInput = document.getElementById('kode_promo');
    const btnApplyPromo = document.getElementById('btnApplyPromo');
    const btnResetPromo = document.getElementById('btnResetPromo');
    const promoHint = document.getElementById('promoHint');

    let selectedPkg = null;
    let promoDiscount = 0;

    function formatRupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function hitungPpn(harga) {
        const ppn = Math.round(harga * (ppnPersen / 100));
        return { ppn, total: harga + ppn };
    }

    function getFilteredPackages() {
        return packages.filter(function (p) { return p.jenis_layanan === JENIS_LAYANAN; });
    }

    function updateSummary() {
        if (!selectedPkg) {
            paketSummary.hidden = true;
            return;
        }
        const harga = Math.max(0, selectedPkg.harga - promoDiscount);
        const calc = hitungPpn(harga);
        document.getElementById('summaryPaketNama').textContent = selectedPkg.nama;
        document.getElementById('summaryHargaPaket').textContent = formatRupiah(harga);
        document.getElementById('summaryPpn').textContent = formatRupiah(calc.ppn);
        document.getElementById('summaryTotal').textContent = formatRupiah(calc.total);
        paketSummary.hidden = false;
    }

    function selectPackage(pkg) {
        selectedPkg = pkg;
        promoDiscount = 0;
        if (kodePromoInput) kodePromoInput.value = '';
        if (btnResetPromo) btnResetPromo.hidden = true;
        if (promoHint) promoHint.textContent = 'Masukkan kode referral khusus untuk mendapatkan penawaran paket harga promo.';

        paketSlugInput.value = pkg.slug;
        paketIdInput.value = String(pkg.id);

        paketGrid.querySelectorAll('.order-paket-card').forEach(function (card) {
            card.classList.toggle('is-selected', card.dataset.id === String(pkg.id));
        });
        updateSummary();
    }

    function renderPackages() {
        const list = getFilteredPackages();
        paketGrid.innerHTML = '';
        selectedPkg = null;
        paketSlugInput.value = '';
        paketIdInput.value = '';
        paketSummary.hidden = true;

        if (list.length === 0) {
            paketEmpty.hidden = false;
            return;
        }
        paketEmpty.hidden = true;

        list.forEach(function (pkg) {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'order-paket-card';
            card.dataset.id = String(pkg.id);
            card.innerHTML =
                '<span class="order-paket-mbps">' + pkg.mbps + ' <small>Mbps</small></span>' +
                '<span class="order-paket-nama">' + escapeHtml(pkg.nama) + '</span>' +
                '<span class="order-paket-harga">' + formatRupiah(pkg.harga) + '/bln</span>';
            card.addEventListener('click', function () { selectPackage(pkg); });
            paketGrid.appendChild(card);
        });

        const pre = cfg.preselectSlug;
        if (pre) {
            const found = list.find(function (p) { return p.slug === pre; });
            if (found) selectPackage(found);
        } else if (list.length === 1) {
            selectPackage(list[0]);
        }
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function isMobileDevice() {
        return /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)
            || (navigator.maxTouchPoints > 1 && window.matchMedia('(max-width: 900px)').matches);
    }

    function parseMapsUrl(val) {
        if (!val) return null;
        const patterns = [
            /@(-?\d+\.?\d*),(-?\d+\.?\d*)/,
            /[?&]q=(-?\d+\.?\d*),(-?\d+\.?\d*)/,
            /!3d(-?\d+\.?\d*)!4d(-?\d+\.?\d*)/,
            /place\/[^/]+\/@(-?\d+\.?\d*),(-?\d+\.?\d*)/,
        ];
        for (let i = 0; i < patterns.length; i++) {
            const m = val.match(patterns[i]);
            if (m) {
                const lat = parseFloat(m[1]);
                const lng = parseFloat(m[2]);
                if (!isNaN(lat) && !isNaN(lng)) return { lat, lng };
            }
        }
        return null;
    }

    renderPackages();

    if (btnApplyPromo) {
        btnApplyPromo.addEventListener('click', function () {
            if (!selectedPkg) {
                alert('Pilih paket internet terlebih dahulu.');
                return;
            }
            const code = (kodePromoInput.value || '').trim().toUpperCase();
            if (!code) return;
            promoDiscount = Math.round(selectedPkg.harga * 0.1);
            btnResetPromo.hidden = false;
            promoHint.textContent = 'Kode "' + code + '" akan divalidasi saat simpan. Estimasi diskon ditampilkan.';
            updateSummary();
        });
    }

    if (btnResetPromo) {
        btnResetPromo.addEventListener('click', function () {
            promoDiscount = 0;
            kodePromoInput.value = '';
            btnResetPromo.hidden = true;
            promoHint.textContent = 'Masukkan kode referral khusus untuk mendapatkan penawaran paket harga promo.';
            updateSummary();
        });
    }

    form.addEventListener('submit', function (e) {
        if (!paketIdInput.value) {
            e.preventDefault();
            alert('Pilih paket internet terlebih dahulu.');
        }
    });

    // --- Map ---
    const mapEl = document.getElementById('orderPickMap');
    const TL = window.TeleportLeaflet;
    if (mapEl && TL && typeof L !== 'undefined') {
        const latInput = document.getElementById('orderLat');
        const lngInput = document.getElementById('orderLng');
        const mapsInput = document.getElementById('link_maps');
        const hint = document.getElementById('orderCoordsHint');
        const coordsDisplay = document.getElementById('orderCoordsDisplay');
        const btnOpenMaps = document.getElementById('btnOpenMaps');
        const btnMyLocation = document.getElementById('btnMyLocation');
        const locationHelp = document.getElementById('orderLocationHelp');
        const locationHelpText = document.getElementById('orderLocationHelpText');
        const searchInput = document.getElementById('orderLocationSearch');
        const btnLocationSearch = document.getElementById('btnLocationSearch');
        const searchResults = document.getElementById('orderLocationResults');
        const areaChips = document.getElementById('orderAreaChips');
        const coverageAreas = Array.isArray(cfg.coverageAreas) ? cfg.coverageAreas : [];

        const map = TL.createMap(mapEl);
        map.setView([-2.5, 118.0], 5);
        let marker = null;
        let searchTimer = null;
        let searchAbort = null;
        let lastSearchQuery = '';

        function refreshMapSize() {
            map.invalidateSize({ animate: false });
        }

        setTimeout(refreshMapSize, 150);
        window.addEventListener('load', refreshMapSize);
        window.addEventListener('resize', refreshMapSize);

        function hideLocationHelp() {
            if (locationHelp) locationHelp.hidden = true;
            if (hint) hint.classList.remove('is-error');
            if (btnMyLocation) btnMyLocation.classList.remove('is-blocked');
        }

        function showLocationToast(title, message, type) {
            let toast = document.getElementById('orderLocationToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'orderLocationToast';
                toast.className = 'order-location-toast';
                toast.setAttribute('role', 'alert');
                toast.setAttribute('aria-live', 'assertive');
                toast.innerHTML =
                    '<button type="button" class="order-location-toast-close" aria-label="Tutup">&times;</button>' +
                    '<strong class="order-location-toast-title"></strong>' +
                    '<p class="order-location-toast-msg"></p>';
                document.body.appendChild(toast);
                toast.querySelector('.order-location-toast-close').addEventListener('click', function () {
                    toast.classList.remove('is-visible');
                });
            }
            toast.classList.toggle('is-success', type === 'success');
            toast.querySelector('.order-location-toast-title').textContent = title;
            toast.querySelector('.order-location-toast-msg').textContent = message;
            toast.classList.add('is-visible');
            clearTimeout(toast._hideTimer);
            toast._hideTimer = setTimeout(function () {
                toast.classList.remove('is-visible');
            }, type === 'success' ? 5000 : 14000);
        }

        function notifyLocationIssue(title, message) {
            if (locationHelp) {
                const strong = locationHelp.querySelector('strong');
                if (strong) strong.textContent = title;
                locationHelp.hidden = false;
                locationHelp.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            if (locationHelpText && message) locationHelpText.textContent = message;
            if (hint) {
                hint.textContent = '⚠️ ' + title;
                hint.classList.add('is-error');
            }
            if (btnMyLocation) btnMyLocation.classList.add('is-blocked');
            showLocationToast(title, message);
        }

        function showLocationHelp(message) {
            notifyLocationIssue('Lokasi GPS tidak bisa diakses', message);
        }

        function applyLocation(lat, lng, label, zoom) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            const url = 'https://www.google.com/maps?q=' + lat + ',' + lng;
            mapsInput.value = url;
            if (marker) map.removeLayer(marker);
            marker = L.marker([lat, lng]).addTo(map);
            map.setView([lat, lng], zoom || 15);
            refreshMapSize();
            const coordLabel = lat.toFixed(5) + ', ' + lng.toFixed(5);
            const text = label ? label + ' (' + coordLabel + ')' : coordLabel;
            hint.textContent = 'Lokasi dipilih: ' + text;
            coordsDisplay.textContent = '📌 ' + text;
            btnOpenMaps.href = url;
            btnOpenMaps.hidden = false;
            hideLocationHelp();
            hideSearchResults();
        }

        function setPoint(lat, lng) {
            applyLocation(lat, lng, '', 15);
        }

        function hideSearchResults() {
            if (!searchResults) return;
            searchResults.hidden = true;
            searchResults.innerHTML = '';
        }

        function renderSearchResults(items) {
            if (!searchResults) return;
            searchResults.innerHTML = '';
            if (!items.length) {
                searchResults.innerHTML = '<li class="order-location-empty">Lokasi tidak ditemukan. Coba nama kota/kecamatan lain.</li>';
                searchResults.hidden = false;
                return;
            }
            items.forEach(function (item) {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'order-location-result';
                btn.innerHTML = '<strong>' + escapeHtml(item.title) + '</strong>' +
                    (item.subtitle ? '<span>' + escapeHtml(item.subtitle) + '</span>' : '');
                btn.addEventListener('click', function () {
                    applyLocation(item.lat, item.lng, item.title, 14);
                    if (searchInput) searchInput.value = item.title;
                });
                li.appendChild(btn);
                searchResults.appendChild(li);
            });
            searchResults.hidden = false;
        }

        function filterCoverageAreas(query) {
            const q = (query || '').trim().toLowerCase();
            if (!q) return coverageAreas.slice(0, 6);
            return coverageAreas.filter(function (a) {
                return a.nama.toLowerCase().includes(q);
            }).slice(0, 6);
        }

        function searchNominatim(query) {
            const q = query.trim();
            if (q.length < 3) return Promise.resolve([]);

            if (searchAbort) searchAbort.abort();
            searchAbort = new AbortController();

            const url = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams({
                q: q,
                format: 'json',
                limit: '5',
                countrycodes: 'id',
                addressdetails: '1',
            });

            return fetch(url, {
                signal: searchAbort.signal,
                headers: { 'Accept-Language': 'id' },
            })
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (rows) {
                    return rows.map(function (row) {
                        return {
                            lat: parseFloat(row.lat),
                            lng: parseFloat(row.lon),
                            title: row.display_name.split(',')[0] || row.display_name,
                            subtitle: row.display_name,
                            source: 'osm',
                        };
                    }).filter(function (item) {
                        return !isNaN(item.lat) && !isNaN(item.lng);
                    });
                })
                .catch(function () { return []; });
        }

        function runLocationSearch(query) {
            const q = (query || '').trim();
            lastSearchQuery = q;
            if (!q) {
                hideSearchResults();
                return;
            }

            const areaHits = filterCoverageAreas(q).map(function (a) {
                return {
                    lat: a.lat,
                    lng: a.lng,
                    title: a.nama,
                    subtitle: a.status === 'active' ? 'Area layanan aktif' : 'Segera hadir',
                    source: 'area',
                };
            });

            if (areaHits.length) {
                renderSearchResults(areaHits);
            } else {
                if (searchResults) {
                    searchResults.innerHTML = '<li class="order-location-empty">Mencari lokasi...</li>';
                    searchResults.hidden = false;
                }
            }

            if (q.length < 3) return;

            searchNominatim(q).then(function (osmHits) {
                if (lastSearchQuery !== q) return;
                const merged = areaHits.slice();
                osmHits.forEach(function (hit) {
                    const dup = merged.some(function (m) {
                        return Math.abs(m.lat - hit.lat) < 0.01 && Math.abs(m.lng - hit.lng) < 0.01;
                    });
                    if (!dup) merged.push(hit);
                });
                renderSearchResults(merged.slice(0, 8));
            });
        }

        function locateUser() {
            return new Promise(function (resolve, reject) {
                if (!navigator.geolocation) {
                    reject({ code: 'UNSUPPORTED' });
                    return;
                }
                if (!window.isSecureContext) {
                    reject({ code: 'INSECURE' });
                    return;
                }

                const fastOpts = { enableHighAccuracy: false, timeout: 10000, maximumAge: 120000 };
                const preciseOpts = { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 };

                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        resolve({
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                            accuracy: pos.coords.accuracy,
                        });
                    },
                    function (err) {
                        if (err.code === 1) {
                            reject(err);
                            return;
                        }
                        navigator.geolocation.getCurrentPosition(
                            function (pos) {
                                resolve({
                                    lat: pos.coords.latitude,
                                    lng: pos.coords.longitude,
                                    accuracy: pos.coords.accuracy,
                                });
                            },
                            reject,
                            preciseOpts
                        );
                    },
                    fastOpts
                );
            });
        }

        function renderAreaChips() {
            if (!areaChips || !coverageAreas.length) return;
            areaChips.innerHTML = '';
            coverageAreas.slice(0, 6).forEach(function (area) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'order-area-chip';
                btn.textContent = area.nama;
                btn.addEventListener('click', function () {
                    if (searchInput) searchInput.value = area.nama;
                    applyLocation(area.lat, area.lng, area.nama, 11);
                });
                areaChips.appendChild(btn);
            });
            areaChips.hidden = false;
        }

        map.on('click', function (e) {
            setPoint(e.latlng.lat, e.latlng.lng);
        });

        function syncMapsInput() {
            const parsed = parseMapsUrl(mapsInput.value.trim());
            if (!parsed) return;
            applyLocation(parsed.lat, parsed.lng, '', 15);
        }

        mapsInput.addEventListener('change', syncMapsInput);
        mapsInput.addEventListener('paste', function () {
            setTimeout(syncMapsInput, 0);
        });

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    runLocationSearch(searchInput.value);
                }, 350);
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    runLocationSearch(searchInput.value);
                }
                if (e.key === 'Escape') hideSearchResults();
            });
            searchInput.addEventListener('focus', function () {
                if (searchInput.value.trim()) {
                    runLocationSearch(searchInput.value);
                } else if (coverageAreas.length) {
                    renderSearchResults(filterCoverageAreas('').map(function (a) {
                        return {
                            lat: a.lat,
                            lng: a.lng,
                            title: a.nama,
                            subtitle: a.status === 'active' ? 'Area layanan aktif' : 'Segera hadir',
                            source: 'area',
                        };
                    }));
                }
            });
        }

        if (btnLocationSearch) {
            btnLocationSearch.addEventListener('click', function () {
                if (searchInput) runLocationSearch(searchInput.value);
            });
        }

        document.addEventListener('click', function (e) {
            if (!searchResults || searchResults.hidden) return;
            if (e.target === searchInput || searchResults.contains(e.target)) return;
            if (btnLocationSearch && btnLocationSearch.contains(e.target)) return;
            hideSearchResults();
        });

        if (btnMyLocation) {
            let geoPermissionState = 'prompt';

            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({ name: 'geolocation' }).then(function (result) {
                    geoPermissionState = result.state;
                    if (result.state === 'denied') {
                        btnMyLocation.classList.add('is-blocked');
                        btnMyLocation.title = 'Izin lokasi diblokir — klik untuk lihat petunjuk';
                        notifyLocationIssue(
                            'Izin Lokasi Diblokir',
                            'Browser memblokir akses GPS. Klik ikon gembok di address bar → Lokasi → Izinkan, lalu klik tombol ini lagi. Atau gunakan kotak pencarian di atas.'
                        );
                    }
                    result.addEventListener('change', function () {
                        geoPermissionState = result.state;
                        if (result.state === 'granted') {
                            btnMyLocation.classList.remove('is-blocked');
                            btnMyLocation.title = '';
                            hideLocationHelp();
                        } else if (result.state === 'denied') {
                            btnMyLocation.classList.add('is-blocked');
                            btnMyLocation.title = 'Izin lokasi diblokir — klik untuk lihat petunjuk';
                        }
                    });
                }).catch(function () { /* Permissions API tidak didukung */ });
            }

            btnMyLocation.addEventListener('click', function () {
                const label = btnMyLocation.textContent;

                if (geoPermissionState === 'denied') {
                    notifyLocationIssue(
                        'Izin Lokasi Diblokir',
                        'Browser memblokir akses GPS. Klik ikon gembok di address bar → Lokasi → Izinkan, lalu klik tombol ini lagi. Atau gunakan kotak pencarian di atas.'
                    );
                    return;
                }

                if (!window.isSecureContext) {
                    notifyLocationIssue(
                        'GPS Tidak Tersedia (HTTP)',
                        'Lokasi GPS hanya bisa dipakai lewat HTTPS atau localhost. Gunakan kotak pencarian lokasi di atas atau klik peta.'
                    );
                    return;
                }

                btnMyLocation.disabled = true;
                btnMyLocation.textContent = '⏳ Mencari lokasi...';
                hideLocationHelp();

                locateUser()
                    .then(function (loc) {
                        const acc = loc.accuracy ? ' (±' + Math.round(loc.accuracy) + ' m)' : '';
                        applyLocation(loc.lat, loc.lng, 'Lokasi Anda' + acc, 16);
                        showLocationToast('Lokasi ditemukan', 'Pin GPS sudah dipasang di peta.', 'success');
                    })
                    .catch(function (err) {
                        if (err && err.code === 1) {
                            geoPermissionState = 'denied';
                            notifyLocationIssue(
                                'Izin Lokasi Ditolak',
                                'Anda menolak akses GPS. Buka pengaturan situs di browser (ikon gembok) → Lokasi → Izinkan. Alternatif: ketik alamat di kotak pencarian atau klik peta.'
                            );
                        } else if (err && err.code === 'INSECURE') {
                            notifyLocationIssue(
                                'GPS Tidak Tersedia (HTTP)',
                                'Lokasi GPS hanya bisa dipakai lewat HTTPS atau localhost. Gunakan kotak pencarian lokasi di atas atau klik peta.'
                            );
                        } else if (err && err.code === 'UNSUPPORTED') {
                            notifyLocationIssue(
                                'GPS Tidak Didukung',
                                'Browser ini tidak mendukung lokasi GPS. Gunakan kotak pencarian di atas atau klik peta.'
                            );
                        } else {
                            notifyLocationIssue(
                                'GPS Gagal Diakses',
                                'Sinyal GPS tidak ditemukan. Pastikan GPS perangkat aktif, atau gunakan kotak pencarian lokasi di atas.'
                            );
                        }
                    })
                    .finally(function () {
                        btnMyLocation.disabled = false;
                        btnMyLocation.textContent = label;
                    });
            });
        }

        renderAreaChips();
        if (coverageAreas.length) {
            const bounds = L.latLngBounds(coverageAreas.map(function (a) { return [a.lat, a.lng]; }));
            if (bounds.isValid()) {
                map.fitBounds(bounds.pad(0.2), { maxZoom: 11, animate: false });
            }
        }
    }

    // --- KTP foto ---
    const fotoInput = document.getElementById('foto_ktp');
    const fotoCamera = document.getElementById('foto_ktp_camera');
    const btnKtpCamera = document.getElementById('btnKtpCamera');
    const btnKtpGallery = document.getElementById('btnKtpGallery');
    const ktpPreview = document.getElementById('ktpPreview');
    const ktpPreviewImg = document.getElementById('ktpPreviewImg');
    const ktpCameraModal = document.getElementById('ktpCameraModal');
    const ktpCameraVideo = document.getElementById('ktpCameraVideo');
    const ktpCameraCanvas = document.getElementById('ktpCameraCanvas');
    const btnKtpCapture = document.getElementById('btnKtpCapture');
    const btnKtpCameraClose = document.getElementById('btnKtpCameraClose');
    const ktpCameraBackdrop = document.getElementById('ktpCameraBackdrop');

    let cameraStream = null;

    function assignFileToInput(file) {
        if (!file || !fotoInput) return;
        const dt = new DataTransfer();
        dt.items.add(file);
        fotoInput.files = dt.files;
        showKtpPreview(file);
    }

    function showKtpPreview(file) {
        if (!file || !ktpPreview || !ktpPreviewImg) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            ktpPreviewImg.src = ev.target.result;
            ktpPreview.hidden = false;
        };
        reader.readAsDataURL(file);
    }

    function bindKtpInput(input) {
        if (!input) return;
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) return;
            assignFileToInput(file);
            input.value = '';
        });
    }

    function stopCameraStream() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (track) { track.stop(); });
            cameraStream = null;
        }
        if (ktpCameraVideo) ktpCameraVideo.srcObject = null;
    }

    function closeCameraModal() {
        stopCameraStream();
        if (ktpCameraModal) ktpCameraModal.hidden = true;
    }

    function openCameraModal() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (fotoCamera) fotoCamera.click();
            return;
        }
        if (!window.isSecureContext) {
            alert('Kamera browser membutuhkan HTTPS atau localhost. Gunakan "Pilih File / Galeri" jika diakses lewat HTTP.');
            if (fotoCamera) fotoCamera.click();
            return;
        }

        navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        }).then(function (stream) {
            cameraStream = stream;
            ktpCameraVideo.srcObject = stream;
            ktpCameraModal.hidden = false;
        }).catch(function () {
            if (fotoCamera) {
                fotoCamera.click();
            } else {
                alert('Tidak bisa membuka kamera. Gunakan Pilih File / Galeri.');
            }
        });
    }

    function captureFromCamera() {
        if (!ktpCameraVideo || !ktpCameraCanvas) return;
        const w = ktpCameraVideo.videoWidth;
        const h = ktpCameraVideo.videoHeight;
        if (!w || !h) return;

        ktpCameraCanvas.width = w;
        ktpCameraCanvas.height = h;
        ktpCameraCanvas.getContext('2d').drawImage(ktpCameraVideo, 0, 0, w, h);

        ktpCameraCanvas.toBlob(function (blob) {
            if (!blob) return;
            const file = new File([blob], 'ktp_' + Date.now() + '.jpg', { type: 'image/jpeg' });
            assignFileToInput(file);
            closeCameraModal();
        }, 'image/jpeg', 0.9);
    }

    if (btnKtpCamera) {
        btnKtpCamera.addEventListener('click', function () {
            if (isMobileDevice() && fotoCamera) {
                fotoCamera.click();
                return;
            }
            openCameraModal();
        });
    }

    if (btnKtpGallery && fotoInput) {
        btnKtpGallery.addEventListener('click', function () {
            fotoInput.click();
        });
    }

    if (btnKtpCapture) btnKtpCapture.addEventListener('click', captureFromCamera);
    if (btnKtpCameraClose) btnKtpCameraClose.addEventListener('click', closeCameraModal);
    if (ktpCameraBackdrop) ktpCameraBackdrop.addEventListener('click', closeCameraModal);

    bindKtpInput(fotoCamera);
    bindKtpInput(fotoInput);
})();
