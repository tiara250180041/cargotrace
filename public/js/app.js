/* CargoTrace front-end helpers: Leaflet maps, weather widget, geocoding (vanilla JS + Fetch API). */
(function () {
    const OSM_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    // Attribution is REQUIRED by the OpenStreetMap tile usage policy.
    const OSM_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> dan kontributor';

    const ESRI_STREET = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}';
    const ESRI_TILES = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    const ESRI_LABELS = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    const ESRI_ATTR = 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community';

    const COLORS = { origin: '#10b981', destination: '#ef4444', point: '#2563eb', exception: '#f59e0b', delayed: '#ef4444', search: '#7c3aed' };
    const LOC_ICONS = { PORT: '⚓', AIRPORT: '✈️', WAREHOUSE: '🏭', CITY: '📍' };
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    window.CargoEsc = esc;

    /** Interactive base map: drag to pan, +/- and double-click to zoom, wheel zoom after a click,
     *  base layers (OpenStreetMap / Esri street / satellite), scale bar and a fullscreen button. */
    function baseMap(id) {
        // Everything interactive is switched on explicitly: drag in any direction, wheel / +- / double-click / pinch / box (Shift+drag) zoom, keyboard arrows.
        const map = L.map(id, {
            dragging: true, inertia: true, scrollWheelZoom: true, doubleClickZoom: true, touchZoom: true, boxZoom: true, keyboard: true,
            zoomControl: true, worldCopyJump: true, minZoom: 2, maxZoom: 20, zoomSnap: 1, zoomDelta: 1, wheelPxPerZoomLevel: 90,
        }).setView([10, 100], 3);
        ['dragging', 'scrollWheelZoom', 'doubleClickZoom', 'touchZoom', 'boxZoom', 'keyboard'].forEach((h) => map[h] && map[h].enable());

        // Native tiles stop at z19; maxZoom 20 simply enlarges them, so the street/house level is always reachable.
        const osm = L.tileLayer(OSM_TILES, { maxZoom: 20, maxNativeZoom: 19, attribution: OSM_ATTR });
        const esriStreet = L.tileLayer(ESRI_STREET, { maxZoom: 20, maxNativeZoom: 19, attribution: ESRI_ATTR });
        const imagery = () => L.tileLayer(ESRI_TILES, { maxZoom: 20, maxNativeZoom: 19, attribution: ESRI_ATTR });
        const sat = imagery();
        const hybrid = L.layerGroup([imagery(), L.tileLayer(ESRI_LABELS, { maxZoom: 20, maxNativeZoom: 19 })]);
        osm.addTo(map);
        map.ctLayers = L.control.layers({
            'Peta jalan (OpenStreetMap) – jalan & bangunan': osm,
            'Peta jalan (Esri)': esriStreet,
            'Satelit – rumah & bangunan': sat,
            'Satelit + nama tempat': hybrid,
        }, {}, { position: 'topright' }).addTo(map);
        L.control.scale({ imperial: false }).addTo(map);

        // Safety net: if OpenStreetMap tiles keep failing (blocked / offline), switch to the Esri street layer automatically.
        let tileErrors = 0;
        osm.on('tileerror', () => {
            if (++tileErrors === 6 && map.hasLayer(osm)) { map.removeLayer(osm); esriStreet.addTo(map); }
        });

        // Leaflet measures its box once; re-measure when the page finishes loading / the window or container changes size.
        const fit = () => map.invalidateSize();
        window.addEventListener('load', () => setTimeout(fit, 50));
        window.addEventListener('resize', fit);
        if (window.ResizeObserver) new ResizeObserver(fit).observe(map.getContainer());
        setTimeout(fit, 300);

        // "My location" button (browser geolocation; needs permission).
        const Loc = L.Control.extend({
            options: { position: 'topleft' },
            onAdd() {
                const box = L.DomUtil.create('div', 'leaflet-bar');
                const btn = L.DomUtil.create('a', 'ct-fs-btn', box);
                btn.href = '#'; btn.title = 'Lokasiku'; btn.setAttribute('role', 'button'); btn.setAttribute('aria-label', 'Tampilkan lokasiku'); btn.textContent = '◎';
                L.DomEvent.on(btn, 'click', (e) => {
                    L.DomEvent.preventDefault(e);
                    if (!navigator.geolocation) { alert('Browser kamu tidak mendukung geolokasi.'); return; }
                    navigator.geolocation.getCurrentPosition((pos) => {
                        const ll = [pos.coords.latitude, pos.coords.longitude];
                        L.circleMarker(ll, { radius: 8, color: '#fff', weight: 3, fillColor: '#2563eb', fillOpacity: 1 }).addTo(map).bindPopup('Kamu di sini').openPopup();
                        map.flyTo(ll, 17, { duration: 1.2 });
                    }, () => alert('Izin lokasi ditolak atau tidak tersedia.'), { enableHighAccuracy: true, timeout: 10000 });
                });
                return box;
            },
        });
        new Loc().addTo(map);

        const FS = L.Control.extend({
            options: { position: 'topleft' },
            onAdd() {
                const box = L.DomUtil.create('div', 'leaflet-bar');
                const btn = L.DomUtil.create('a', 'ct-fs-btn', box);
                btn.href = '#'; btn.title = 'Layar penuh'; btn.setAttribute('role', 'button'); btn.setAttribute('aria-label', 'Ubah peta layar penuh'); btn.textContent = '⛶';
                const toggle = (on) => {
                    const el = map.getContainer();
                    el.classList.toggle('map-fullscreen', on ?? !el.classList.contains('map-fullscreen'));
                    document.body.style.overflow = el.classList.contains('map-fullscreen') ? 'hidden' : '';
                    setTimeout(() => map.invalidateSize(), 80);
                };
                L.DomEvent.on(btn, 'click', (e) => { L.DomEvent.preventDefault(e); toggle(); });
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggle(false); });
                return box;
            },
        });
        new FS().addTo(map);
        return map;
    }

    const legend = (map, items) => {
        const c = L.control({ position: 'bottomleft' });
        c.onAdd = () => {
            const d = L.DomUtil.create('div', 'ct-legend');
            d.innerHTML = items.map(([color, label]) => '<div><i style="background:' + color + '"></i>' + label + '</div>').join('');
            return d;
        };
        c.addTo(map);
    };
    const pin = (latlng, color, letter) => L.marker(latlng, {
        icon: L.divIcon({ className: '', html: '<div class="ct-pin" style="background:' + color + '"><span>' + letter + '</span></div>', iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -28] }),
    });
    const dot = (latlng, color, radius = 7) => L.circleMarker(latlng, { radius, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 });
    const popup = (title, lines) => '<div style="min-width:150px"><div style="font-weight:700;margin-bottom:2px">' + esc(title) + '</div>'
        + lines.filter(Boolean).map((l) => '<div style="font-size:12px;color:#475569">' + esc(l) + '</div>').join('') + '</div>';

    /** Vehicle marker: plane for AIR, ship for SEA, truck for LAND (red pulsing ring when delayed). */
    const vehicleIcon = (s) => L.divIcon({
        className: '',
        html: '<div class="ct-vehicle' + (s.delayed ? ' is-delayed' : '') + '" style="--c:' + esc(s.color) + '"><span>' + s.icon + '</span></div>',
        iconSize: [40, 40], iconAnchor: [20, 20], popupAnchor: [0, -22],
    });
    const vehiclePopup = (s) => '<div style="min-width:190px"><div style="font-size:15px;font-weight:700">' + s.icon + ' <a href="' + esc(s.url) + '" style="color:#1d4ed8">' + esc(s.number) + '</a></div>'
        + '<div style="font-size:12px;color:#475569">' + esc(s.mode_label) + '</div>'
        + '<div style="margin:4px 0;font-size:12px"><b>' + esc(s.status) + '</b>' + (s.delayed ? ' <span style="color:#dc2626;font-weight:700">· terlambat</span>' : '') + '</div>'
        + '<div style="font-size:12px;color:#475569">Sekarang: ' + esc(s.where) + '</div>'
        + '<div style="font-size:12px;color:#475569">' + esc(s.origin.name) + ' → ' + esc(s.destination.name) + '</div>'
        + '<div style="font-size:12px;color:#475569">ETA: ' + esc(s.eta || '—') + '</div>'
        + '<div style="font-size:11px;color:#94a3b8">Posisi per ' + esc(s.updated || '—') + '</div></div>';

    /** Every saved Location as a small icon marker (grouped in one toggleable layer). */
    function locationsLayer(map, locations) {
        const group = L.layerGroup();
        (locations || []).forEach((l) => {
            L.marker([l.lat, l.lng], {
                icon: L.divIcon({ className: '', html: '<div class="ct-loc" title="' + esc(l.name) + '"><span>' + (LOC_ICONS[l.type] || '📍') + '</span></div>', iconSize: [24, 24], iconAnchor: [12, 12], popupAnchor: [0, -12] }),
                zIndexOffset: -200,
            }).bindPopup(popup(l.name, [l.type + ' · ' + l.city + ', ' + l.country])).addTo(group);
        });
        group.addTo(map);
        map.ctLayers.addOverlay(group, '📍 Lokasi (' + (locations || []).length + ')');
        return group;
    }

    /** "LIVE" badge with the time of the last refresh (bottom right). */
    function liveBadge(map) {
        const c = L.control({ position: 'bottomright' });
        let el;
        c.onAdd = () => { el = L.DomUtil.create('div', 'ct-live'); el.innerHTML = '<span class="ct-live-dot"></span> LIVE · <span class="t">–</span>'; return el; };
        c.addTo(map);
        return { set: (text, ok = true) => { el.querySelector('.t').textContent = text; el.classList.toggle('is-off', !ok); } };
    }

    /** Search box on the map: saved Locations first (instant), then places / addresses (OpenStreetMap). */
    function searchBox(map, cfg) {
        const box = document.createElement('div');
        box.className = 'ct-search';
        box.innerHTML = '<div class="ct-search-field"><span aria-hidden="true">🔎</span><input type="search" placeholder="Cari kota, pelabuhan, bandara, atau alamat…" autocomplete="off" aria-label="Cari di peta"></div><div class="ct-search-results" hidden></div>';
        map.getContainer().appendChild(box);
        L.DomEvent.disableClickPropagation(box);
        L.DomEvent.disableScrollPropagation(box);
        const input = box.querySelector('input'), list = box.querySelector('.ct-search-results');
        let marker = null, timer = null, seq = 0;

        const go = (lat, lng, label, sub, zoom, bbox) => {
            if (marker) map.removeLayer(marker);
            marker = pin([lat, lng], COLORS.search, '★').addTo(map).bindPopup(popup(label, [sub]));
            // Countries / cities come with a bounding box (fit it); exact addresses zoom right down to the building.
            if (bbox && bbox.length === 4 && bbox.every((n) => Number.isFinite(n))) map.flyToBounds([[bbox[0], bbox[2]], [bbox[1], bbox[3]]], { maxZoom: 18, duration: 1.2, padding: [30, 30] });
            else map.flyTo([lat, lng], zoom, { duration: 1.2 });
            map.once('moveend', () => marker && marker.openPopup());
            list.hidden = true;
        };
        const row = (icon, title, sub, onClick) => {
            const li = document.createElement('button');
            li.type = 'button'; li.className = 'ct-search-item';
            li.innerHTML = '<span class="ic">' + icon + '</span><span class="tx"><b>' + esc(title) + '</b><small>' + esc(sub) + '</small></span>';
            li.addEventListener('click', onClick);
            return li;
        };
        const heading = (t) => { const h = document.createElement('div'); h.className = 'ct-search-h'; h.textContent = t; return h; };
        const render = (q, remote) => {
            list.innerHTML = '';
            const needle = q.toLowerCase();
            const local = (cfg.locations || []).filter((l) => (l.name + ' ' + l.city + ' ' + l.country + ' ' + l.type).toLowerCase().includes(needle)).slice(0, 6);
            const ships = (cfg.shipments || []).filter((s) => s.number.toLowerCase().includes(needle)).slice(0, 4);
            if (ships.length) {
                list.appendChild(heading('Pengiriman'));
                ships.forEach((s) => list.appendChild(row(s.icon, s.number, s.status + ' · ' + s.where, () => go(s.lat, s.lng, s.number, s.status, 7))));
            }
            if (local.length) {
                list.appendChild(heading('Lokasi tersimpan'));
                local.forEach((l) => list.appendChild(row(LOC_ICONS[l.type] || '📍', l.name, l.city + ', ' + l.country, () => go(l.lat, l.lng, l.name, l.city + ', ' + l.country, 16))));
            }
            if (remote) {
                if (remote.places && remote.places.length) {
                    list.appendChild(heading('Tempat & alamat'));
                    remote.places.forEach((p) => list.appendChild(row('🌍', p.display_name.split(',').slice(0, 2).join(','), p.display_name, () => go(p.latitude, p.longitude, p.display_name.split(',')[0], p.display_name, 17, p.boundingbox))));
                } else if (remote.error) {
                    const n = document.createElement('div'); n.className = 'ct-search-h'; n.textContent = 'Pencarian online sedang tidak tersedia'; list.appendChild(n);
                }
            }
            if (!list.children.length) {
                const n = document.createElement('div'); n.className = 'ct-search-h'; n.textContent = remote === null ? 'Mencari…' : 'Tempat tidak ditemukan'; list.appendChild(n);
            }
            list.hidden = false;
        };
        input.addEventListener('input', () => {
            const q = input.value.trim();
            clearTimeout(timer);
            if (q.length < 2) { list.hidden = true; return; }
            render(q, q.length >= 3 ? null : { places: [] });
            if (q.length < 3) return;
            timer = setTimeout(() => runRemote(q), 350);
        });
        // Server search first (saved Locations + OpenStreetMap); if it is unavailable, ask OpenStreetMap straight from the browser.
        async function runRemote(q) {
            const mine = ++seq;
            let remote = null;
            try {
                if (cfg.searchUrl) {
                    const res = await fetch(cfg.searchUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const body = await res.json().catch(() => ({}));
                    if (res.ok && body.data && body.data.places && body.data.places.length) remote = { places: body.data.places };
                }
            } catch (e) { /* fall through to the browser search */ }
            if (!remote) {
                try {
                    const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=8&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                    const rows = await r.json();
                    remote = { places: rows.map((x) => ({ display_name: x.display_name, latitude: parseFloat(x.lat), longitude: parseFloat(x.lon), boundingbox: x.boundingbox ? [parseFloat(x.boundingbox[0]), parseFloat(x.boundingbox[1]), parseFloat(x.boundingbox[2]), parseFloat(x.boundingbox[3])] : null })) };
                } catch (e) { remote = { places: [], error: 'network' }; }
            }
            if (mine === seq) render(q, remote);
        }
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); const first = list.querySelector('.ct-search-item'); if (first) first.click(); }
            if (e.key === 'Escape') { list.hidden = true; input.blur(); }
        });
        document.addEventListener('click', (e) => { if (!box.contains(e.target)) list.hidden = true; });
    }

    /** Draws/moves/removes vehicle markers so that new data moves the vehicles smoothly. */
    function vehicleLayer(map, onSelect) {
        const group = L.layerGroup().addTo(map);
        const markers = new Map();
        return {
            group, markers,
            sync(list) {
                const seen = new Set();
                list.forEach((s) => {
                    seen.add(s.id);
                    let m = markers.get(s.id);
                    if (!m) {
                        m = L.marker([s.lat, s.lng], { icon: vehicleIcon(s), riseOnHover: true, zIndexOffset: 500 }).addTo(group);
                        m.on('click', () => onSelect && onSelect(m._ct));
                        markers.set(s.id, m);
                    } else {
                        m.setLatLng([s.lat, s.lng]);
                        m.setIcon(vehicleIcon(s));
                    }
                    m._ct = s;
                    m.bindPopup(vehiclePopup(s));
                });
                [...markers.keys()].forEach((id) => { if (!seen.has(id)) { group.removeLayer(markers.get(id)); markers.delete(id); } });
            },
        };
    }

    const poll = (url, handler, ms = 20000) => {
        const tick = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('http ' + res.status);
                handler(await res.json(), true);
            } catch (e) { handler(null, false); }
        };
        setInterval(tick, ms);
    };

    window.CargoMap = {
        /** Shipment detail map: origin (A), destination (B), tracking trail, vehicle at the live position, all Locations. */
        shipment(id, data) {
            const el = document.getElementById(id);
            if (!el || typeof L === 'undefined') { if (el) el.textContent = 'Pustaka peta tidak bisa dimuat.'; return; }
            const map = baseMap(id);
            const bounds = [];

            const o = [data.origin.lat, data.origin.lng], d = [data.destination.lat, data.destination.lng];
            pin(o, COLORS.origin, 'A').bindPopup(popup('Asal', [data.origin.name])).addTo(map);
            pin(d, COLORS.destination, 'B').bindPopup(popup('Tujuan', [data.destination.name])).addTo(map);
            bounds.push(o, d);

            const path = [];
            data.points.forEach((p) => {
                const ll = [p.lat, p.lng];
                path.push(ll); bounds.push(ll);
                dot(ll, p.exception ? COLORS.exception : COLORS.point, 6)
                    .bindPopup(popup(p.status, [p.time, p.location, p.exception ? 'Peristiwa pengecualian' : null])).addTo(map);
            });
            L.polyline([o, d], { color: '#94a3b8', weight: 2, dashArray: '6 8' }).addTo(map);
            if (path.length > 1) L.polyline(path, { color: COLORS.point, weight: 4, opacity: .8 }).addTo(map);

            locationsLayer(map, data.locations);
            const vehicles = vehicleLayer(map);
            vehicles.sync([data.current]);
            vehicles.markers.forEach((m) => m.openPopup());
            const live = liveBadge(map);
            live.set('now');
            searchBox(map, { locations: data.locations, shipments: [], searchUrl: data.searchUrl });

            legend(map, [[COLORS.origin, 'Asal (A)'], [COLORS.destination, 'Tujuan (B)'], [COLORS.point, 'Titik pelacakan'], [COLORS.exception, 'Pengecualian'], [data.current.color, data.current.icon + ' ' + data.current.mode_label]]);
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 6 });

            if (data.pollUrl) {
                poll(data.pollUrl, (body, ok) => {
                    if (!ok) { live.set('offline', false); return; }
                    vehicles.sync([body.data]);
                    live.set(body.server_time || 'now');
                });
            }
        },

        /** Dashboard map: every Location + a vehicle icon for every active shipment, refreshed every 20 s. */
        dashboard(id, data) {
            const el = document.getElementById(id);
            if (!el || typeof L === 'undefined') { if (el) el.textContent = 'Pustaka peta tidak bisa dimuat.'; return; }
            const map = baseMap(id);
            let routeLine = null;
            const showRoute = (s) => {
                if (routeLine) map.removeLayer(routeLine);
                routeLine = L.polyline([[s.origin.lat, s.origin.lng], [s.lat, s.lng], [s.destination.lat, s.destination.lng]],
                    { color: s.color, weight: 3, opacity: .8, dashArray: '8 8' }).addTo(map);
            };
            map.on('click', () => { if (routeLine) { map.removeLayer(routeLine); routeLine = null; } });

            locationsLayer(map, data.locations);
            const vehicles = vehicleLayer(map, showRoute);
            vehicles.sync(data.shipments);
            map.ctLayers.addOverlay(vehicles.group, '🚚 Pengiriman');
            const live = liveBadge(map);
            live.set(data.server_time || 'now');
            const cfg = { locations: data.locations, shipments: data.shipments, searchUrl: data.searchUrl };
            searchBox(map, cfg);

            legend(map, [['#0ea5e9', '✈️ Udara'], ['#2563eb', '🚢 Laut'], ['#d97706', '🚚 Darat'], ['#ef4444', 'Denyut merah = terlambat']]);
            const pts = [...data.shipments.map((s) => [s.lat, s.lng]), ...data.locations.map((l) => [l.lat, l.lng])];
            if (pts.length) map.fitBounds(pts, { padding: [30, 30], maxZoom: 5 });

            if (data.pollUrl) {
                poll(data.pollUrl, (body, ok) => {
                    if (!ok) { live.set('offline', false); return; }
                    vehicles.sync(body.data.shipments);
                    cfg.shipments = body.data.shipments;
                    live.set(body.data.server_time || 'now');
                });
            }
        },

        /** Locations page: all saved Locations on one searchable map. */
        locations(id, data) {
            const el = document.getElementById(id);
            if (!el || typeof L === 'undefined') { if (el) el.textContent = 'Pustaka peta tidak bisa dimuat.'; return; }
            const map = baseMap(id);
            const group = locationsLayer(map, data.locations);
            searchBox(map, { locations: data.locations, shipments: [], searchUrl: data.searchUrl });
            legend(map, [['⚓', 'Pelabuhan'], ['✈️', 'Bandara'], ['🏭', 'Gudang'], ['📍', 'Kota']].map(([i, t]) => ['transparent', i + ' ' + t]));
            const pts = data.locations.map((l) => [l.lat, l.lng]);
            if (pts.length) map.fitBounds(pts, { padding: [30, 30], maxZoom: 6 });
            return group;
        },
    };

    window.CargoWeather = {
        async load(el) {
            if (!el) return;
            try {
                const res = await fetch(el.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const body = await res.json().catch(() => ({}));
                if (!res.ok) { el.textContent = 'Cuaca tidak tersedia: ' + (body.message || 'galat layanan'); return; }
                if (!body.data) { el.textContent = body.message || 'Data cuaca tidak tersedia.'; return; }
                const w = body.data;
                el.innerHTML = '<div class="text-2xl font-semibold text-slate-800">' + esc(w.temperature_c) + '°C</div>'
                    + '<div>' + esc(w.description) + '</div>'
                    + '<div class="text-xs">Angin ' + esc(w.wind_kmh ?? '—') + ' km/j · Hujan ' + esc(w.precipitation_mm ?? '—') + ' mm</div>';
            } catch (e) {
                el.textContent = 'Cuaca tidak tersedia (galat jaringan).';
            }
        },
    };

    const wxIcon = (d) => {
        d = (d || '').toLowerCase();
        if (d.includes('thunder')) return '⛈️'; if (d.includes('snow')) return '❄️'; if (d.includes('rain') || d.includes('drizzle')) return '🌧️';
        if (d.includes('fog')) return '🌫️'; if (d.includes('overcast')) return '☁️'; if (d.includes('partly')) return '⛅'; if (d.includes('mainly')) return '🌤️';
        return d.includes('clear') ? '☀️' : '🌡️';
    };
    const renderWx = (w) => '<div class="flex items-center gap-2"><span class="text-2xl">' + wxIcon(w.description) + '</span><span class="text-xl font-semibold text-slate-800">' + esc(w.temperature_c) + '°C</span></div>'
        + '<div class="text-slate-600">' + esc(w.description) + '</div>'
        + '<div class="text-xs text-slate-400">Angin ' + esc(w.wind_kmh ?? '—') + ' km/j · Hujan ' + esc(w.precipitation_mm ?? '—') + ' mm</div>';

    window.CargoCountries = {
        async bind() {
            const grid = document.getElementById('country-grid');
            if (!grid) return;
            const status = document.getElementById('weather-status');
            const cards = [...grid.querySelectorAll('.country-card')];
            const flag = (code) => String.fromCodePoint(...[...code].map((c) => 0x1F1E6 + c.charCodeAt(0) - 65));
            grid.querySelectorAll('[data-flag]').forEach((el) => { el.textContent = flag(el.dataset.flag); });

            document.getElementById('country-search').addEventListener('input', (e) => {
                const q = e.target.value.trim().toLowerCase();
                cards.forEach((c) => c.classList.toggle('hidden', q !== '' && !c.dataset.name.includes(q)));
            });

            const size = 40; let done = 0, failed = 0;
            for (let i = 0; i < cards.length; i += size) {
                const batch = cards.slice(i, i + size);
                status.textContent = 'Memuat cuaca… ' + done + ' / ' + cards.length;
                try {
                    const res = await fetch(grid.dataset.url + '?codes=' + batch.map((c) => c.dataset.code).join(','), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const body = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(body.message || 'galat layanan');
                    batch.forEach((c) => {
                        const w = body.data[c.dataset.code];
                        c.querySelector('.weather-box').innerHTML = w ? renderWx(w) : '<span class="text-slate-400">Tidak ada data</span>';
                    });
                } catch (e) {
                    failed += batch.length;
                    batch.forEach((c) => { c.querySelector('.weather-box').textContent = 'Tidak tersedia'; });
                    status.textContent = 'Cuaca tidak tersedia: ' + e.message;
                }
                done += batch.length;
            }
            if (failed === 0) status.textContent = 'Diperbarui baru saja · ' + cards.length + ' negara';
            else status.textContent += ' (sebagian negara gagal dimuat; muat ulang untuk mencoba lagi)';
        },
    };

    // Currency dropdown with flag + code + name (flag images: emoji flags do not render in Chrome on Windows)
    window.CargoFlagSelect = {
        init() {
            document.querySelectorAll('select[data-flag-select]').forEach((sel) => {
                if (sel.dataset.fsDone) return;
                sel.dataset.fsDone = '1';
                const opts = Array.from(sel.options);
                const wrap = document.createElement('div'); wrap.className = 'fxsel';
                const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'input fxsel-btn';
                btn.setAttribute('aria-haspopup', 'listbox');
                const list = document.createElement('div'); list.className = 'fxsel-list'; list.hidden = true;
                const q = document.createElement('input'); q.type = 'search'; q.placeholder = 'Cari mata uang atau negara…'; q.setAttribute('aria-label', 'Cari mata uang');
                const ul = document.createElement('ul'); ul.setAttribute('role', 'listbox');
                list.append(q, ul);
                const flag = (o) => {
                    const img = document.createElement('img'); img.className = 'fxsel-flag'; img.alt = ''; img.loading = 'lazy';
                    img.src = 'https://flagcdn.com/w40/' + o.dataset.flag + '.png';
                    img.onerror = () => { const s = document.createElement('span'); s.textContent = o.dataset.emoji || '🏳️'; img.replaceWith(s); };
                    return img;
                };
                const paint = () => {
                    const o = sel.options[sel.selectedIndex];
                    btn.textContent = '';
                    const t = document.createElement('span'); t.className = 't'; t.textContent = o.textContent;
                    const caret = document.createElement('span'); caret.textContent = '▾'; caret.setAttribute('aria-hidden', 'true');
                    btn.append(flag(o), t, caret);
                };
                const fill = (term) => {
                    ul.textContent = '';
                    const needle = (term || '').toLowerCase();
                    opts.filter((o) => !needle || o.textContent.toLowerCase().includes(needle)).forEach((o) => {
                        const li = document.createElement('li'); li.setAttribute('role', 'option');
                        if (o.value === sel.value) li.className = 'on';
                        li.append(flag(o), document.createTextNode(o.textContent));
                        li.addEventListener('click', () => { sel.value = o.value; sel.dispatchEvent(new Event('change', { bubbles: true })); close(); });
                        ul.appendChild(li);
                    });
                    if (!ul.children.length) { const li = document.createElement('li'); li.textContent = 'Tidak ada yang cocok.'; ul.appendChild(li); }
                };
                const close = () => { list.hidden = true; paint(); };
                btn.addEventListener('click', () => {
                    if (!list.hidden) { close(); return; }
                    q.value = ''; fill(''); list.hidden = false; q.focus();
                    const on = ul.querySelector('.on'); if (on) on.scrollIntoView({ block: 'center' });
                });
                q.addEventListener('input', () => fill(q.value));
                q.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); if (e.key === 'Enter') { e.preventDefault(); const f = ul.querySelector('li'); if (f) f.click(); } });
                document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) { if (!list.hidden) close(); } });
                sel.addEventListener('change', paint);
                sel.style.display = 'none';
                sel.parentNode.insertBefore(wrap, sel);
                wrap.append(btn, list, sel);
                paint();
            });
        },
    };

    window.CargoFx = {
        bind() {
            window.CargoFlagSelect.init();
            const form = document.getElementById('fxForm');
            if (!form) return;
            const amount = document.getElementById('fx-amount'), from = document.getElementById('fx-from'),
                to = document.getElementById('fx-to'), out = document.getElementById('fx-result');
            const fmt = (n, max = 4) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: max }).format(n);

            const run = async () => {
                out.textContent = 'Memuat…';
                const q = new URLSearchParams({ from: from.value, to: to.value, amount: amount.value || 1 });
                try {
                    const res = await fetch(form.dataset.url + '?' + q, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const body = await res.json().catch(() => ({}));
                    if (!res.ok) { out.textContent = 'Kurs tidak tersedia: ' + (body.message || 'galat layanan'); return; }
                    const d = body.data;
                    out.innerHTML = '<div class="text-2xl font-semibold text-slate-800">' + esc(fmt(d.amount, 2)) + ' ' + esc(d.from)
                        + ' = ' + esc(fmt(d.result, 2)) + ' ' + esc(d.to) + '</div>'
                        + '<div>1 ' + esc(d.from) + ' = ' + esc(fmt(d.rate, 6)) + ' ' + esc(d.to) + '</div>'
                        + '<div>1 ' + esc(d.to) + ' = ' + esc(fmt(d.inverse_rate, 6)) + ' ' + esc(d.from) + '</div>'
                        + '<div class="mt-1 text-xs text-slate-400">' + esc(d.source) + (d.rate_date ? ' · ' + esc(d.rate_date) : '') + ' · hanya sebagai informasi</div>';
                } catch (e) {
                    out.textContent = 'Kurs tidak tersedia (galat jaringan).';
                }
            };

            // Rates of every country against the selected "From" currency
            const box = document.getElementById('fx-rates-box'), body = document.getElementById('fx-rates-body'),
                title = document.getElementById('fx-rates-title'), search = document.getElementById('fx-rates-search');
            let rows = [];
            const draw = () => {
                const q = search.value.trim().toLowerCase();
                const list = rows.filter((r) => !q || r.country.toLowerCase().includes(q) || r.currency.toLowerCase().includes(q) || r.currency_name.toLowerCase().includes(q));
                body.innerHTML = list.map((r) => '<tr><td class="td"><img src="https://flagcdn.com/w20/' + esc(String(r.country_code).toLowerCase()) + '.png" alt="" width="20" height="14" style="display:inline-block;vertical-align:middle;margin-right:6px;border-radius:2px" onerror="this.style.display=\'none\'">' + esc(r.country) + '</td><td class="td">' + esc(r.currency) + ' <span class="text-xs text-slate-400">' + esc(r.currency_name) + '</span></td><td class="td text-right font-medium">'
                    + (r.rate === null ? '—' : esc(fmt(r.rate, 6))) + '</td></tr>').join('') || '<tr><td class="td" colspan="3">Tidak ada yang cocok.</td></tr>';
            };
            const loadRates = async () => {
                if (!box.open) return;
                title.textContent = 'Memuat…';
                try {
                    const res = await fetch(form.dataset.ratesUrl + '?base=' + from.value, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const b = await res.json().catch(() => ({}));
                    if (!res.ok) { title.textContent = 'Tidak tersedia: ' + (b.message || 'galat layanan'); return; }
                    rows = b.data.rows; title.textContent = '1 ' + b.data.base + ' equals… (' + (b.data.rate_date || 'latest') + ')'; draw();
                } catch (e) { title.textContent = 'Tidak tersedia (galat jaringan).'; }
            };
            box.addEventListener('toggle', loadRates);
            search.addEventListener('input', draw);

            form.addEventListener('submit', (e) => { e.preventDefault(); run(); });
            from.addEventListener('change', loadRates);
            document.getElementById('fx-swap').addEventListener('click', () => {
                [from.value, to.value] = [to.value, from.value];
                to.dispatchEvent(new Event('change'));
                from.dispatchEvent(new Event('change')); // repaints the flag dropdowns and reloads the rates
                run();
            });
            run();
        },
    };

    window.CargoGeocode = {
        bind(form) {
            if (!form) return;
            const btn = document.getElementById('geoBtn'), msg = document.getElementById('geoMsg');
            btn.addEventListener('click', async () => {
                const query = [form.name.value, form.city.value, form.country.value].filter(Boolean).join(', ');
                if (query.length < 2) { msg.textContent = 'Masukkan nama / kota dulu.'; return; }
                msg.textContent = 'Mencari…';
                try {
                    const res = await fetch(form.dataset.geocodeUrl + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const body = await res.json().catch(() => ({}));
                    if (!res.ok) { msg.textContent = (body.message || 'Pencarian lokasi gagal') + ' — kamu bisa mengisi koordinat secara manual.'; return; }
                    if (!body.data.length) { msg.textContent = body.message; return; }
                    const best = body.data[0];
                    form.latitude.value = best.latitude.toFixed(6);
                    form.longitude.value = best.longitude.toFixed(6);
                    msg.textContent = 'Found: ' + best.display_name;
                } catch (e) {
                    msg.textContent = 'Galat jaringan — isi koordinat secara manual.';
                }
            });
        },
    };
})();
