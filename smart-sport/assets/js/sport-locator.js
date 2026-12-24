/* MyBledi Smart Sport — Smart Stadium Locator (Tunisia) + admin GPS picker */
document.addEventListener('DOMContentLoaded', () => {
    const TUNISIA_CENTER = [34.0, 9.5];
    const TUNISIA_ZOOM = 6;
    const TUNISIA_BOUNDS = [[30.1, 7.3], [37.6, 11.8]];

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    };

    // 1. Public interactive stadium map
    const frontMapEl = document.getElementById('tunisiaStadiumMap');
    if (frontMapEl && typeof L !== 'undefined') {
        const stadiums = JSON.parse(frontMapEl.dataset.stadiums || '[]');
        const gouvernorats = JSON.parse(frontMapEl.dataset.gouvernorats || '{}');
        const villesMap = JSON.parse(frontMapEl.dataset.villesMap || '{}');
        const selectedGov = frontMapEl.dataset.selectedGov || '';

        const map = L.map(frontMapEl, {
            center: TUNISIA_CENTER,
            zoom: TUNISIA_ZOOM,
            minZoom: 6,
            maxBounds: TUNISIA_BOUNDS
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const markersById = {};
        const boundsPoints = [];

        stadiums.forEach((st) => {
            if (st.latitude === null || st.longitude === null || st.latitude === '' || st.longitude === '') {
                return;
            }
            const lat = parseFloat(st.latitude);
            const lng = parseFloat(st.longitude);
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const popupHtml = `
                <div class="sc-map-popup">
                    <strong>${escapeHtml(st.nom_stadium)}</strong>
                    <span>${escapeHtml(st.gouvernorat || 'Tunisia')}${st.ville ? ' &bull; ' + escapeHtml(st.ville) : ''}</span><br>
                    <small>${escapeHtml(st.adresse)}</small><br>
                    <small>Capacity: ${parseInt(st.capacite, 10)} &bull; ${parseInt(st.total_matchs, 10)} match(es)</small><br>
                    <a href="smart-sport.php?id_stadium=${parseInt(st.id_stadium, 10)}#matches">View matches &rarr;</a>
                </div>
            `;

            const marker = L.marker([lat, lng]).addTo(map).bindPopup(popupHtml);
            markersById[String(st.id_stadium)] = marker;
            boundsPoints.push([lat, lng]);
        });

        if (boundsPoints.length === 1) {
            map.setView(boundsPoints[0], 14);
        } else if (boundsPoints.length > 1 && !selectedGov) {
            map.fitBounds(boundsPoints, { padding: [40, 40], maxZoom: 12 });
        } else if (selectedGov && gouvernorats[selectedGov]) {
            const g = gouvernorats[selectedGov];
            map.setView([g.lat, g.lng], g.zoom || 11);
        }

        const govSelect = document.getElementById('st_gouvernorat');
        const villeSelect = document.getElementById('st_ville');
        if (govSelect && villeSelect) {
            govSelect.addEventListener('change', () => {
                const gov = govSelect.value;
                if (gov && gouvernorats[gov]) {
                    const g = gouvernorats[gov];
                    map.flyTo([g.lat, g.lng], g.zoom || 11);
                } else {
                    map.flyTo(TUNISIA_CENTER, TUNISIA_ZOOM);
                }

                const currentVille = villeSelect.value;
                villeSelect.innerHTML = '<option value="">All cities</option>';
                const list = gov ? (villesMap[gov] || []) : Object.values(villesMap).flat();
                Array.from(new Set(list)).sort().forEach((v) => {
                    const opt = document.createElement('option');
                    opt.value = v;
                    opt.textContent = v;
                    if (v === currentVille) opt.selected = true;
                    villeSelect.appendChild(opt);
                });
            });
        }

        const resetBtn = document.getElementById('resetTunisiaZoom');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => map.flyTo(TUNISIA_CENTER, TUNISIA_ZOOM));
        }

        document.querySelectorAll('.js-zoom-stadium').forEach((btn) => {
            btn.addEventListener('click', () => {
                const lat = parseFloat(btn.dataset.lat || '');
                const lng = parseFloat(btn.dataset.lng || '');
                const id = String(btn.dataset.id || '');
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    frontMapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    map.flyTo([lat, lng], 15);
                    if (markersById[id]) markersById[id].openPopup();
                }
            });
        });
    }

    // 2. Admin stadium GPS picker
    const pickerMapEl = document.getElementById('adminStadiumPickerMap');
    if (pickerMapEl && typeof L !== 'undefined') {
        const gouvernorats = JSON.parse(pickerMapEl.dataset.gouvernorats || '{}');
        const govInput = document.getElementById('gouvernorat');
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');

        let initLat = parseFloat((latInput?.value || '').replace(',', '.'));
        let initLng = parseFloat((lngInput?.value || '').replace(',', '.'));
        const hasInitialCoords = !Number.isNaN(initLat) && !Number.isNaN(initLng);

        let startCenter = TUNISIA_CENTER;
        let startZoom = TUNISIA_ZOOM;
        if (hasInitialCoords) {
            startCenter = [initLat, initLng];
            startZoom = 15;
        } else if (govInput && govInput.value && gouvernorats[govInput.value]) {
            const g = gouvernorats[govInput.value];
            startCenter = [g.lat, g.lng];
            startZoom = g.zoom || 11;
        }

        const pickerMap = L.map(pickerMapEl, {
            center: startCenter,
            zoom: startZoom,
            minZoom: 6,
            maxBounds: TUNISIA_BOUNDS
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(pickerMap);

        let marker = null;
        const setMarker = (lat, lng) => {
            if (latInput) latInput.value = Number(lat).toFixed(6);
            if (lngInput) lngInput.value = Number(lng).toFixed(6);
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(pickerMap);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    if (latInput) latInput.value = pos.lat.toFixed(6);
                    if (lngInput) lngInput.value = pos.lng.toFixed(6);
                });
            }
        };

        if (hasInitialCoords) setMarker(initLat, initLng);

        pickerMap.on('click', (e) => setMarker(e.latlng.lat, e.latlng.lng));

        if (govInput) {
            govInput.addEventListener('change', () => {
                const g = gouvernorats[govInput.value];
                if (g) pickerMap.flyTo([g.lat, g.lng], g.zoom || 11);
            });
        }

        const syncInputsToMarker = () => {
            const lat = parseFloat((latInput?.value || '').replace(',', '.'));
            const lng = parseFloat((lngInput?.value || '').replace(',', '.'));
            if (!Number.isNaN(lat) && !Number.isNaN(lng) && lat >= 30 && lat <= 38 && lng >= 7 && lng <= 12) {
                setMarker(lat, lng);
                pickerMap.flyTo([lat, lng], 15);
            }
        };
        if (latInput) latInput.addEventListener('change', syncInputsToMarker);
        if (lngInput) lngInput.addEventListener('change', syncInputsToMarker);
    }
});
