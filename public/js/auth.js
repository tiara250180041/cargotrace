/* Login / register polish: particle route network, 3D tilt, typing progress, password eye, loading button. Does not touch form submission. */
(function () {
    const reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---- particle network ("shipping routes") ---- */
    const cv = document.getElementById('au-particles');
    if (cv && !reduce) {
        const ctx = cv.getContext('2d');
        let w, h, pts = [];
        const mouse = { x: -999, y: -999 };
        const size = () => {
            const r = window.devicePixelRatio || 1;
            w = cv.clientWidth; h = cv.clientHeight; cv.width = w * r; cv.height = h * r; ctx.setTransform(r, 0, 0, r, 0, 0);
            pts = Array.from({ length: Math.min(70, Math.floor(w * h / 18000)) }, () => ({ x: Math.random() * w, y: Math.random() * h, vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35 }));
        };
        size(); addEventListener('resize', size);
        addEventListener('mousemove', (e) => { mouse.x = e.clientX; mouse.y = e.clientY; });
        (function tick() {
            ctx.clearRect(0, 0, w, h);
            for (const p of pts) {
                p.x += p.vx; p.y += p.vy;
                if (p.x < 0 || p.x > w) p.vx *= -1; if (p.y < 0 || p.y > h) p.vy *= -1;
                const dm = Math.hypot(p.x - mouse.x, p.y - mouse.y);
                if (dm < 140) { p.x += (p.x - mouse.x) * .01; p.y += (p.y - mouse.y) * .01; }
                ctx.beginPath(); ctx.arc(p.x, p.y, 1.8, 0, 6.283); ctx.fillStyle = 'rgba(165,243,252,.85)'; ctx.fill();
            }
            for (let i = 0; i < pts.length; i++) for (let j = i + 1; j < pts.length; j++) {
                const d = Math.hypot(pts[i].x - pts[j].x, pts[i].y - pts[j].y);
                if (d < 130) { ctx.strokeStyle = 'rgba(103,232,249,' + (0.28 * (1 - d / 130)) + ')'; ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(pts[i].x, pts[i].y); ctx.lineTo(pts[j].x, pts[j].y); ctx.stroke(); }
            }
            requestAnimationFrame(tick);
        })();
    }

    const card = document.querySelector('.au-card');
    if (!card) return;

    /* ---- 3D tilt ---- */
    if (!reduce && matchMedia('(hover: hover)').matches) {
        const tgt = card.parentElement, wrap = tgt.parentElement;
        wrap.addEventListener('mousemove', (e) => {
            const r = card.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
            tgt.style.transform = 'rotateY(' + (x * 7).toFixed(2) + 'deg) rotateX(' + (-y * 7).toFixed(2) + 'deg)';
        });
        wrap.addEventListener('mouseleave', () => { tgt.style.transform = ''; });
    }

    const form = card.querySelector('form');
    if (!form) return;

    /* ---- password eye + caps lock ---- */
    form.querySelectorAll('input[type=password]').forEach((inp) => {
        const box = document.createElement('div'); box.style.position = 'relative'; inp.parentNode.insertBefore(box, inp); box.appendChild(inp); inp.style.paddingRight = '2.5rem';
        const eye = document.createElement('button'); eye.type = 'button'; eye.className = 'au-eye'; eye.setAttribute('aria-label', 'Tampilkan atau sembunyikan kata sandi'); eye.textContent = '👁️';
        eye.addEventListener('click', () => { const show = inp.type === 'password'; inp.type = show ? 'text' : 'password'; eye.textContent = show ? '🙈' : '👁️'; });
        box.appendChild(eye);
        const caps = document.createElement('div'); caps.className = 'au-caps'; caps.textContent = '⚠️ Caps Lock aktif'; box.after(caps);
        inp.addEventListener('keyup', (e) => { caps.style.display = e.getModifierState && e.getModifierState('CapsLock') ? 'block' : 'none'; });
    });

    /* ---- typing progress (truck drives along the bar as fields get filled) ---- */
    const req = [...form.querySelectorAll('input[required]')];
    const prog = document.createElement('div'); prog.className = 'au-prog'; prog.innerHTML = '<b></b><span aria-hidden="true">🚚</span>';
    const btn = form.querySelector('button:not([type=button])');
    if (btn) btn.before(prog);
    const update = () => {
        if (!req.length) return;
        const ok = req.filter((i) => i.value.trim() !== '' && i.checkValidity()).length;
        const pct = Math.round(ok / req.length * 100);
        prog.firstChild.style.width = pct + '%'; prog.lastChild.style.left = pct + '%';
        req.forEach((i) => i.classList.toggle('au-ok', i.value.trim() !== '' && i.checkValidity()));
    };
    form.addEventListener('input', update); update();
    setTimeout(update, 400);   // browser autofill

    /* ---- loading state on submit (the form still submits normally) ---- */
    if (btn) {
        const text = btn.textContent.trim();
        btn.classList.add('au-btn');
        btn.innerHTML = '<span class="au-lbl">' + text + '</span><span class="au-load"><span class="au-spin"></span><span>' + (/regist/i.test(text) ? 'Membuat akun…' : 'Sedang masuk…') + '</span></span><span class="au-road-mini"><i></i></span>';
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;
            requestAnimationFrame(() => { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); });
        });
        addEventListener('pageshow', () => btn.classList.remove('is-loading'));   // back button
    }
    if (card.querySelector('.bg-red-50')) { card.classList.add('au-shake'); }   // wrong credentials: shake
})();
