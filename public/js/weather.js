/* CargoTrace Weather Explorer: any country / city / district / village / address / map click -> real forecast (Open-Meteo). Vanilla JS + Fetch. */
(function () {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const root = document.getElementById('wx-explorer');
    if (!root) return;

    const urls = { places: root.dataset.places, forecast: root.dataset.forecast };
    const $ = (id) => document.getElementById(id);
    const input = $('wx-q'), list = $('wx-suggest'), out = $('wx-out'), status = $('wx-status');
    let unit = 'C', current = null, timer = null, seq = 0, marker = null, map = null, auto = null, hours48 = false;

    const T = (c) => (c == null ? '—' : unit === 'C' ? Math.round(c) + '°C' : Math.round(c * 9 / 5 + 32) + '°F');
    const n = (v, d = 0) => (v == null ? '—' : Number(v).toFixed(d));
    const hh = (iso) => (iso || '').slice(11, 16);
    const dayName = (iso) => new Date(iso + 'T12:00:00').toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });

    async function getJson(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(body.message || 'galat layanan');
        return body;
    }

    /* ---------- search ---------- */
    async function searchPlaces(q) {
        const mine = ++seq;
        list.hidden = false; list.innerHTML = '<div class="px-3 py-2 text-xs text-slate-400">Mencari…</div>';
        let places = [];
        try { places = (await getJson(urls.places + '?q=' + encodeURIComponent(q))).data || []; }
        catch (e) {
            // browser fallback: ask OpenStreetMap directly
            try {
                const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=8&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                places = (await r.json()).map((x) => ({ name: x.display_name.split(',')[0], label: x.display_name, latitude: +x.lat, longitude: +x.lon, kind: 'address' }));
            } catch (e2) { places = null; }
        }
        if (mine !== seq) return;
        if (places === null) { list.innerHTML = '<div class="px-3 py-2 text-xs text-red-600">Pencarian tempat tidak tersedia (cek koneksi internet kamu).</div>'; return; }
        if (!places.length) { list.innerHTML = '<div class="px-3 py-2 text-xs text-slate-500">Tempat tidak ditemukan. Try another spelling, or click the map.</div>'; return; }
        list.innerHTML = '';
        places.forEach((p) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'flex w-full items-start gap-2 px-3 py-2 text-left hover:bg-sky-50';
            b.innerHTML = '<span aria-hidden="true">' + (p.kind === 'address' ? '🏠' : '📍') + '</span><span class="min-w-0"><b class="block truncate text-sm text-slate-800">' + esc(p.name) + '</b><small class="block truncate text-xs text-slate-500">' + esc(p.label) + '</small></span>';
            b.addEventListener('click', () => { list.hidden = true; input.value = p.label; load(p.latitude, p.longitude, p.label, true); });
            list.appendChild(b);
        });
    }
    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { list.hidden = true; return; }
        timer = setTimeout(() => searchPlaces(q), 350);
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); const f = list.querySelector('button'); if (f) f.click(); else if (input.value.trim().length > 1) searchPlaces(input.value.trim()); }
        if (e.key === 'Escape') list.hidden = true;
    });
    document.addEventListener('click', (e) => { if (!list.contains(e.target) && e.target !== input) list.hidden = true; });

    /* ---------- map picker ---------- */
    function initMap() {
        if (!window.L || !$('wx-map')) return;
        map = L.map('wx-map', { worldCopyJump: true, minZoom: 2, maxZoom: 19, scrollWheelZoom: true, dragging: true }).setView([-2, 118], 4);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> dan kontributor' }).addTo(map);
        map.on('click', (e) => load(e.latlng.lat, e.latlng.lng, null, false));
        setTimeout(() => map.invalidateSize(), 300);
    }
    function pin(lat, lng, zoom) {
        if (!map) return;
        if (marker) map.removeLayer(marker);
        marker = L.marker([lat, lng]).addTo(map);
        map.flyTo([lat, lng], zoom, { duration: 1 });
    }

    /* ---------- render ---------- */
    function render() {
        if (!current) return;
        const d = current, c = d.current, tz = d.timezone || '';
        const tile = (ic, label, val, sub) => '<div class="rounded-xl bg-white/70 p-3 shadow-sm"><div class="text-xs text-slate-500">' + ic + ' ' + label + '</div><div class="text-lg font-semibold text-slate-800">' + val + '</div>' + (sub ? '<div class="text-[11px] text-slate-400">' + sub + '</div>' : '') + '</div>';
        const arrow = c.wind_degrees == null ? '' : '<span style="display:inline-block;transform:rotate(' + (c.wind_degrees + 180) + 'deg)">↑</span> ';
        const hours = d.hourly.slice(0, hours48 ? 48 : 24);
        const today = d.daily[0] || {};
        const minAll = Math.min(...d.daily.map((x) => x.min_c)), maxAll = Math.max(...d.daily.map((x) => x.max_c)), span = Math.max(1, maxAll - minAll);

        out.innerHTML =
            '<div class="rounded-2xl bg-gradient-to-br ' + (c.is_day ? 'from-sky-100 via-white to-cyan-50' : 'from-slate-200 via-slate-100 to-indigo-100') + ' p-5">'
            + '<div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><h3 class="truncate text-lg font-semibold text-slate-800" title="' + esc(d.place) + '">📍 ' + esc(d.place) + '</h3>'
            + '<div class="text-xs text-slate-500">' + n(d.latitude, 4) + ', ' + n(d.longitude, 4) + (d.elevation_m != null ? ' · ' + Math.round(d.elevation_m) + ' m' : '') + ' · ' + esc(tz) + ' · waktu setempat ' + esc(hh(c.time)) + '</div></div>'
            + '<div class="flex gap-2"><button type="button" id="wx-unit" class="btn-secondary" title="Ganti satuan">°' + (unit === 'C' ? 'F' : 'C') + '</button><button type="button" id="wx-refresh" class="btn-primary">↻ Segarkan</button></div></div>'
            + '<div class="mt-3 flex flex-wrap items-center gap-4"><div class="text-6xl leading-none" aria-hidden="true">' + c.icon + '</div><div><div class="text-5xl font-bold text-slate-900">' + T(c.temperature_c) + '</div><div class="text-base text-slate-600">' + esc(c.description) + ' · terasa seperti ' + T(c.feels_like_c) + '</div></div>'
            + '<div class="ml-auto text-sm text-slate-600">Tertinggi ' + T(today.max_c) + ' · Terendah ' + T(today.min_c) + '<br>🌅 ' + esc(hh(today.sunrise)) + ' · 🌇 ' + esc(hh(today.sunset)) + '</div></div>'
            + '<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">'
            + tile('💧', 'Kelembapan', n(c.humidity) + '%', '')
            + tile('💨', 'Angin', n(c.wind_kmh, 1) + ' km/j', arrow + esc(c.wind_direction || '') + (c.wind_degrees != null ? ' (' + Math.round(c.wind_degrees) + '°)' : '') + (c.wind_gust_kmh != null ? ' · embusan ' + n(c.wind_gust_kmh) : ''))
            + tile('🧭', 'Tekanan', n(c.pressure_hpa) + ' hPa', 'permukaan ' + n(c.surface_pressure_hpa) + ' hPa')
            + tile('🌧️', 'Curah hujan', n(c.precipitation_mm, 1) + ' mm', 'hari ini ' + n(today.precipitation_mm, 1) + ' mm · ' + n(today.rain_probability) + '% peluang')
            + tile('☁️', 'Tutupan awan', n(c.cloud_cover) + '%', '')
            + tile('🕶️', 'Indeks UV (maks)', n(today.uv_index, 1), '')
            + tile('🌡️', 'Terasa seperti', T(c.feels_like_c), '')
            + tile('🛰️', 'Sumber', 'Open-Meteo', 'diperbarui ' + new Date(d.fetched_at).toLocaleTimeString('id-ID'))
            + '</div></div>'

            + '<div class="mt-5"><div class="mb-2 flex items-center justify-between"><h4 class="font-semibold text-slate-800">⏱️ Prakiraan per jam</h4><button type="button" id="wx-hours" class="text-xs text-brand-500 hover:underline">' + (hours48 ? 'Tampilkan 24 jam' : 'Tampilkan 48 jam') + '</button></div>'
            + '<div class="flex gap-2 overflow-x-auto pb-2" tabindex="0" aria-label="Prakiraan per jam">' + hours.map((h, i) =>
                '<div class="min-w-[84px] shrink-0 rounded-xl border border-slate-200 bg-white p-2 text-center"><div class="text-xs text-slate-500">' + (i === 0 ? 'Sekarang' : esc(hh(h.time))) + '</div><div class="text-2xl" title="' + esc(h.description) + '">' + h.icon + '</div><div class="font-semibold">' + T(h.temperature_c) + '</div>'
                + '<div class="text-[11px] text-sky-600">💧 ' + n(h.rain_probability) + '%</div><div class="text-[11px] text-slate-400">' + n(h.wind_kmh) + ' km/h ' + esc(h.wind_direction || '') + '</div></div>').join('') + '</div></div>'

            + '<div class="mt-5"><h4 class="mb-2 font-semibold text-slate-800">📅 Prakiraan 7 hari</h4><div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">' + d.daily.map((x, i) =>
                '<div class="grid grid-cols-12 items-center gap-2 px-3 py-2 text-sm"><div class="col-span-4 sm:col-span-2 font-medium">' + (i === 0 ? 'Hari ini' : esc(dayName(x.date))) + '</div>'
                + '<div class="col-span-8 sm:col-span-3 truncate"><span class="text-xl">' + x.icon + '</span> <span class="text-slate-600">' + esc(x.description) + '</span></div>'
                + '<div class="col-span-12 sm:col-span-4 flex items-center gap-2"><span class="w-12 text-right text-slate-500">' + T(x.min_c) + '</span><div class="relative h-2 flex-1 rounded-full bg-slate-100"><div class="absolute h-2 rounded-full bg-gradient-to-r from-sky-400 to-orange-400" style="left:' + ((x.min_c - minAll) / span * 100) + '%;width:' + Math.max(6, (x.max_c - x.min_c) / span * 100) + '%"></div></div><span class="w-12 font-semibold">' + T(x.max_c) + '</span></div>'
                + '<div class="col-span-12 sm:col-span-3 text-xs text-slate-500 sm:text-right">💧 ' + n(x.precipitation_mm, 1) + ' mm (' + n(x.rain_probability) + '%) · 💨 ' + n(x.wind_max_kmh) + ' km/h ' + esc(x.wind_direction || '') + '</div></div>').join('') + '</div></div>';

        $('wx-unit').onclick = () => { unit = unit === 'C' ? 'F' : 'C'; render(); };
        $('wx-refresh').onclick = () => load(current.latitude, current.longitude, current.place, false, true);
        $('wx-hours').onclick = () => { hours48 = !hours48; render(); };
    }

    /* ---------- load ---------- */
    async function load(lat, lng, name, fly, refresh) {
        status.textContent = 'Memuat data cuaca nyata…';
        if (fly !== false || !map) pin(lat, lng, fly ? 11 : 8); else pin(lat, lng, Math.max(map.getZoom(), 8));
        try {
            const q = new URLSearchParams({ lat, lng }); if (name) q.set('name', name); if (refresh) q.set('refresh', 1);
            const body = await getJson(urls.forecast + '?' + q);
            if (!body.data) { out.innerHTML = '<div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">' + esc(body.message) + '</div>'; status.textContent = ''; return; }
            current = body.data; render();
            status.textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID') + ' · segarkan otomatis tiap 10 menit';
            clearInterval(auto); auto = setInterval(() => load(current.latitude, current.longitude, current.place, false, true), 600000);
            try { localStorage.setItem('ct-wx-last', JSON.stringify({ lat, lng, name: current.place })); } catch (e) { /* optional */ }
        } catch (e) {
            out.innerHTML = '<div class="rounded-xl bg-red-50 p-4 text-sm text-red-700">Cuaca tidak tersedia: ' + esc(e.message) + '. Cek koneksi internet kamu lalu tekan Segarkan.</div>';
            status.textContent = '';
        }
    }

    /* ---------- helpers: my location, quick picks, country cards ---------- */
    $('wx-me').addEventListener('click', () => {
        if (!navigator.geolocation) { alert('Geolokasi tidak didukung oleh browser ini.'); return; }
        navigator.geolocation.getCurrentPosition((p) => load(p.coords.latitude, p.coords.longitude, null, true), () => alert('Izin lokasi ditolak atau tidak tersedia.'), { timeout: 10000 });
    });
    root.querySelectorAll('[data-quick]').forEach((b) => b.addEventListener('click', () => { const [la, lo] = b.dataset.quick.split(','); input.value = b.textContent.trim(); load(+la, +lo, b.textContent.trim(), true); }));
    window.CargoWxOpen = (lat, lng, name) => { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); input.value = name; load(lat, lng, name, true); };

    initMap();
    let last = null;
    try { last = JSON.parse(localStorage.getItem('ct-wx-last') || 'null'); } catch (e) { /* ignore */ }
    if (last && last.lat != null) load(last.lat, last.lng, last.name, true); else load(-6.2088, 106.8456, 'Jakarta, Indonesia', true);
})();
