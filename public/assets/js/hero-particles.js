/**
 * Hero network particles — gerakan konsisten (tidak freeze)
 */
(function () {
    const canvas = document.getElementById('heroParticles');
    if (!canvas || !canvas.getContext) return;

    const prefersReduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Tetap gerak meski reduce — hanya pelan (biar tidak “mati”)
    const speedScale = prefersReduce ? 0.35 : 1;
    const ctx = canvas.getContext('2d', { alpha: true });
    const hero = canvas.closest('.hero') || canvas.parentElement;

    let width = 0;
    let height = 0;
    let dpr = 1;
    let particles = [];
    let raf = 0;
    let running = false;
    let lastTs = 0;
    let mouse = { x: 0, y: 0, active: false };

    const LINK_DIST = 175;
    const MOUSE_DIST = 200;

    function countForSize(w, h) {
        const n = Math.round((w * h) / 9000);
        return Math.max(48, Math.min(95, n));
    }

    function makeParticle() {
        const speed = (1.4 + Math.random() * 2.2) * speedScale;
        const angle = Math.random() * Math.PI * 2;
        return {
            x: Math.random() * width,
            y: Math.random() * height,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            r: 1.8 + Math.random() * 2.2,
            pulse: Math.random() * Math.PI * 2,
            cyan: Math.random() > 0.35,
        };
    }

    function resize() {
        const rect = hero.getBoundingClientRect();
        width = Math.max(1, Math.floor(rect.width));
        height = Math.max(1, Math.floor(rect.height));
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const need = countForSize(width, height);
        if (particles.length === 0) {
            particles = Array.from({ length: need }, makeParticle);
        } else if (Math.abs(particles.length - need) > 12) {
            // Sesuaikan jumlah tanpa reset total (hindari “loncat” diam)
            while (particles.length < need) particles.push(makeParticle());
            while (particles.length > need) particles.pop();
            for (const p of particles) {
                p.x = Math.min(width, Math.max(0, p.x));
                p.y = Math.min(height, Math.max(0, p.y));
            }
        }
    }

    function step(dt) {
        // dt dalam detik, clamp supaya tidak loncat saat tab idle
        const t = Math.min(0.05, Math.max(0.008, dt));
        const frameBoost = t * 60; // normalisasi ke ~60fps

        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];
            p.x += p.vx * frameBoost;
            p.y += p.vy * frameBoost;
            p.pulse += 0.05 * frameBoost;

            if (p.x < -40) p.x = width + 40;
            else if (p.x > width + 40) p.x = -40;
            if (p.y < -40) p.y = height + 40;
            else if (p.y > height + 40) p.y = -40;

            if (mouse.active) {
                const dx = p.x - mouse.x;
                const dy = p.y - mouse.y;
                const dist = Math.hypot(dx, dy);
                if (dist < MOUSE_DIST && dist > 0.5) {
                    const force = ((MOUSE_DIST - dist) / MOUSE_DIST) * 1.4 * frameBoost;
                    p.x += (dx / dist) * force;
                    p.y += (dy / dist) * force;
                }
            }
        }
    }

    function paint() {
        ctx.clearRect(0, 0, width, height);

        for (let i = 0; i < particles.length; i++) {
            const a = particles[i];
            for (let j = i + 1; j < particles.length; j++) {
                const b = particles[j];
                const dx = a.x - b.x;
                const dy = a.y - b.y;
                const distSq = dx * dx + dy * dy;
                if (distSq < LINK_DIST * LINK_DIST) {
                    const dist = Math.sqrt(distSq);
                    const alpha = (1 - dist / LINK_DIST) * 0.7;
                    ctx.beginPath();
                    ctx.strokeStyle = 'rgba(125, 211, 252,' + alpha + ')';
                    ctx.lineWidth = 1.2;
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(b.x, b.y);
                    ctx.stroke();
                }
            }
        }

        if (mouse.active) {
            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                const dist = Math.hypot(p.x - mouse.x, p.y - mouse.y);
                if (dist < MOUSE_DIST) {
                    const alpha = (1 - dist / MOUSE_DIST) * 0.55;
                    ctx.beginPath();
                    ctx.strokeStyle = 'rgba(186, 230, 253,' + alpha + ')';
                    ctx.lineWidth = 1.4;
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(mouse.x, mouse.y);
                    ctx.stroke();
                }
            }
            ctx.beginPath();
            ctx.fillStyle = 'rgba(56, 189, 248, 0.22)';
            ctx.arc(mouse.x, mouse.y, 16, 0, Math.PI * 2);
            ctx.fill();
        }

        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];
            const glow = 0.72 + Math.sin(p.pulse) * 0.28;
            ctx.beginPath();
            ctx.fillStyle = p.cyan
                ? 'rgba(34, 211, 238,' + (0.32 * glow) + ')'
                : 'rgba(59, 130, 246,' + (0.32 * glow) + ')';
            ctx.arc(p.x, p.y, p.r * 3, 0, Math.PI * 2);
            ctx.fill();

            ctx.beginPath();
            ctx.fillStyle = p.cyan
                ? 'rgba(186, 230, 253,' + (0.95 * glow) + ')'
                : 'rgba(147, 197, 253,' + (0.92 * glow) + ')';
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function tick(ts) {
        if (!running) return;
        if (!lastTs) lastTs = ts;
        const dt = (ts - lastTs) / 1000;
        lastTs = ts;

        try {
            step(dt);
            paint();
        } catch (err) {
            // Jangan biarkan error mematikan loop
            console.warn('[hero-particles]', err);
        }

        raf = requestAnimationFrame(tick);
    }

    function start() {
        if (running) return;
        running = true;
        lastTs = 0;
        raf = requestAnimationFrame(tick);
    }

    function stop() {
        running = false;
        lastTs = 0;
        if (raf) cancelAnimationFrame(raf);
        raf = 0;
    }

    let resizeTimer = 0;
    function onResize() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            resize();
            if (!running) start();
        }, 80);
    }

    resize();
    start();

    window.addEventListener('resize', onResize, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            resize();
            start();
        }
    });

    hero.addEventListener('pointermove', (e) => {
        const rect = canvas.getBoundingClientRect();
        mouse.x = e.clientX - rect.left;
        mouse.y = e.clientY - rect.top;
        mouse.active = true;
    }, { passive: true });

    hero.addEventListener('pointerleave', () => {
        mouse.active = false;
    });
})();
