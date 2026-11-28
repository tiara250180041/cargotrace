/* CargoTrace front-end helpers: Leaflet maps, weather widget, geocoding (vanilla JS + Fetch API). */
(function () {
    const OSM_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    // Attribution is REQUIRED by the OpenStreetMap tile usage policy.
    const OSM_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';

    function baseMap(id) {
        const map = L.map(id, { scrollWheelZoom: false }).setView([20, 0], 2);
        L.tileLayer(OSM_TILES, { maxZoom: 19, attribution: OSM_ATTR }).addTo(map);
        return map;
    }
    const dot = (latlng, color, radius = 7) => L.circleMarker(latlng, { radius, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 });
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    window.CargoMap = {
        shipment(id, data) {
            const el = document.getElementById(id);
            if (!el || typeof L === 'undefined') { if (el) el.textContent = 'Map library could not be loaded.'; return; }
            const map = baseMap(id);
            const bounds = [];

            const o = [data.origin.lat, data.origin.lng], d = [data.destination.lat, data.destination.lng];
            dot(o, '#22b573', 9).bindPopup('<b>Origin</b><br>' + esc(data.origin.name)).addTo(map);
            dot(d, '#dc2626', 9).bindPopup('<b>Destination</b><br>' + esc(data.destination.name)).addTo(map);
            bounds.push(o, d);

            const path = [];
            data.points.forEach((p) => {
                const ll = [p.lat, p.lng];
                path.push(ll); bounds.push(ll);
                dot(ll, p.exception ? '#f97316' : '#1d7fb8', 6)
                    .bindPopup('<b>' + esc(p.status) + '</b><br>' + esc(p.time) + '<br>' + esc(p.location))
                    .addTo(map);
            });
            if (path.length > 1) L.polyline(path, { color: '#1d7fb8', weight: 3, opacity: .7 }).addTo(map);
            L.polyline([o, d], { color: '#94a3b8', weight: 2, dashArray: '6 8' }).addTo(map);

            // Current location = the latest valid point
            const last = [...data.points].reverse().find((p) => !p.exception) || data.points[data.points.length - 1];
            if (last) {
                L.circleMarker([last.lat, last.lng], { radius: 13, color: '#1d7fb8', weight: 3, fill: false }).addTo(map)
                    .bindPopup('<b>Current location</b><br>' + esc(last.status) + '<br>' + esc(last.time) + '<br>' + esc(last.location));
            }
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 6 });
        },

        dashboard(id, points) {
            const el = document.getElementById(id);
            if (!el || typeof L === 'undefined') { if (el) el.textContent = 'Map library could not be loaded.'; return; }
            const map = baseMap(id);
            const bounds = [];
            points.forEach((p) => {
                const ll = [p.lat, p.lng]; bounds.push(ll);
                dot(ll, p.delayed ? '#dc2626' : '#1d7fb8', 7)
                    .bindPopup('<b>' + esc(p.number) + '</b><br>' + esc(p.status) + (p.delayed ? ' (delayed)' : '') + '<br>' + esc(p.time))
                    .addTo(map);
            });
            if (bounds.length) map.fitBounds(bounds, { padding: [25, 25], maxZoom: 5 });
        },
    };

    window.CargoWeather = {
        async load(el) {
            if (!el) return;
            try {
                const res = await fetch(el.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const body = await res.json().catch(() => ({}));
                if (!res.ok) { el.textContent = 'Weather unavailable: ' + (body.message || 'service error'); return; }
                if (!body.data) { el.textContent = body.message || 'No weather data available.'; return; }
                const w = body.data;
                el.innerHTML = '<div class="text-2xl font-semibold text-slate-800">' + esc(w.temperature_c) + '°C</div>'
                    + '<div>' + esc(w.description) + '</div>'
                    + '<div class="text-xs">Wind ' + esc(w.wind_kmh ?? '—') + ' km/h · Rain ' + esc(w.precipitation_mm ?? '—') + ' mm</div>';
            } catch (e) {
                el.textContent = 'Weather unavailable (network error).';
            }
        },
    };

    window.CargoGeocode = {
        bind(form) {
            if (!form) return;
            const btn = document.getElementById('geoBtn'), msg = document.getElementById('geoMsg');
            btn.addEventListener('click', async () => {
                const query = [form.name.value, form.city.value, form.country.value].filter(Boolean).join(', ');
                if (query.length < 2) { msg.textContent = 'Enter a name / city first.'; return; }
                msg.textContent = 'Searching…';
                try {
                    const res = await fetch(form.dataset.geocodeUrl + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const body = await res.json().catch(() => ({}));
                    if (!res.ok) { msg.textContent = (body.message || 'Geocoding failed') + ' — you can enter coordinates manually.'; return; }
                    if (!body.data.length) { msg.textContent = body.message; return; }
                    const best = body.data[0];
                    form.latitude.value = best.latitude.toFixed(6);
                    form.longitude.value = best.longitude.toFixed(6);
                    msg.textContent = 'Found: ' + best.display_name;
                } catch (e) {
                    msg.textContent = 'Network error — enter coordinates manually.';
                }
            });
        },
    };
})();
