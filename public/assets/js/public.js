/**
 * Public Landing Page JS â€” MPA (Multi Page Application)
 */
const legacyHashPages = {
    beranda: 'index.php',
    paket: 'paket.php',
    promo: 'promo.php',
    cakupan: 'lokasi.php',
    lokasi: 'lokasi.php',
    profil: 'profil.php',
    faq: 'faq.php',
    kontak: 'kontak.php',
    'cara-daftar': 'paket.php',
};
const legacyHash = window.location.hash.replace('#', '');
if (legacyHash && legacyHashPages[legacyHash]) {
    const target = legacyHashPages[legacyHash];
    const current = window.location.pathname.split('/').pop() || 'index.php';
    if (current !== target.split('/').pop()) {
        window.location.replace(`${target}${legacyHash === 'cara-daftar' ? '#cara-daftar' : ''}`);
    }
}

const pageConfig = window.TELEPORT_PAGE || {};
const navbar = document.getElementById('navbar');

if (navbar && pageConfig.isHome) {
    window.addEventListener('scroll', () => {
        navbar.classList.toggle('scrolled', window.scrollY > 50);
    }, { passive: true });
}

const navToggle = document.getElementById('navToggle');
const navMenu = document.getElementById('navMenu');

function setNavOpen(open) {
    if (!navMenu || !navToggle) return;
    navMenu.classList.toggle('open', open);
    navToggle.classList.toggle('open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.body.classList.toggle('nav-open', open);
}

if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
        setNavOpen(!navMenu.classList.contains('open'));
    });
    navMenu.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => setNavOpen(false));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setNavOpen(false);
    });
}

function toggleFaq(btn) {
    const item = btn.closest('.faq-item');
    const wasOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item.open').forEach(el => el.classList.remove('open'));
    if (!wasOpen) item.classList.add('open');
}

function openChat(message) {
    if (window.telebot) {
        if (message) {
            window.telebot.sendMessage(message);
        } else {
            window.telebot.open();
        }
    }
}

const speedEl = document.getElementById('speedCounter');
const speedFill = document.querySelector('.speed-fill');
if (speedEl) {
    const speeds = [50, 100, 150, 200, 100];
    let idx = 0;
    setInterval(() => {
        idx = (idx + 1) % speeds.length;
        speedEl.style.opacity = '0';
        setTimeout(() => {
            speedEl.textContent = speeds[idx];
            speedEl.style.opacity = '1';
            if (speedFill) speedFill.style.width = `${Math.min(speeds[idx] / 2, 100)}%`;
        }, 220);
    }, 3200);
}

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

document.querySelectorAll('.layanan-card, .promo-card, .step-card, .faq-item, .stat-item, .kontak-card').forEach((el, i) => {
    el.classList.add('reveal');
    el.style.transitionDelay = `${(i % 4) * 0.07}s`;
    observer.observe(el);
});

document.querySelectorAll('[data-count]').forEach(el => {
    const target = parseInt(el.dataset.count, 10);
    if (!target) return;

    const useK = target >= 1000;
    const finalValue = useK ? Math.floor(target / 1000) : target;
    const duration = 1800;
    let started = false;

    const statObserver = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting || started) return;
        started = true;
        statObserver.disconnect();

        const start = performance.now();
        const animate = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const value = Math.floor(eased * finalValue);
            el.textContent = useK ? `${value}K+` : `${value}+`;
            if (progress < 1) requestAnimationFrame(animate);
        };
        requestAnimationFrame(animate);
    }, { threshold: 0.5 });

    statObserver.observe(el);
});

function initInfiniteCarousel(config) {
    const section = config.sectionSelector ? document.querySelector(config.sectionSelector) : null;
    const viewport = document.getElementById(config.viewportId);
    const track = document.getElementById(config.trackId);
    const prevBtn = document.getElementById(config.prevId);
    const nextBtn = document.getElementById(config.nextId);
    const progress = document.querySelector(config.progressSelector);
    const cardClass = config.cardClass;
    if (!viewport || !track || !cardClass) return;

    const cardSel = `.${cardClass}`;
    const AUTOPLAY_MS = config.autoplayMs ?? 4000;
    const PAUSE_AFTER_INTERACT_MS = 7000;
    const SCROLL_MS = 600;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let cardIndex = 0;
    let isAnimating = false;
    let animRaf = null;
    let autoplayTimer = null;
    let resumeTimer = null;
    let isVisible = false;
    let isHovered = false;
    let isPaused = false;

    const realItems = () => [...track.querySelectorAll(`${cardSel}:not([data-carousel-clone])`)];
    const allItems = () => [...track.querySelectorAll(cardSel)];
    const realCount = () => realItems().length;

    const perView = () => {
        const w = viewport.clientWidth;
        if (w < 640) return 1;
        if (w < 992) return 2;
        return 3;
    };

    const maxPage = () => Math.max(0, realCount() - perView());

    const metrics = () => {
        const gap = parseFloat(getComputedStyle(track).gap) || 20;
        const pv = perView();
        const vw = viewport.clientWidth;
        const cardW = Math.max(1, (vw - gap * (pv - 1)) / pv);
        return { gap, pv, cardW, step: cardW + gap };
    };

    const rebuildClones = () => {
        track.querySelectorAll('[data-carousel-clone]').forEach((el) => el.remove());
        const real = realItems();
        const pv = perView();
        if (real.length <= pv) return;

        real.slice(-pv).forEach((card) => {
            const clone = card.cloneNode(true);
            clone.setAttribute('data-carousel-clone', 'head');
            clone.setAttribute('aria-hidden', 'true');
            track.insertBefore(clone, track.firstChild);
        });

        real.slice(0, pv).forEach((card) => {
            const clone = card.cloneNode(true);
            clone.setAttribute('data-carousel-clone', 'tail');
            clone.setAttribute('aria-hidden', 'true');
            track.appendChild(clone);
        });
    };

    const indexOffset = (idx) => {
        const { step, pv } = metrics();
        return Math.round((pv + Math.max(0, idx)) * step);
    };

    const maxIndex = () => maxPage();

    const indexFromX = () => {
        const { step, pv } = metrics();
        const max = maxIndex();
        const physical = Math.round(currentX / step);
        const raw = physical - pv;
        return Math.max(0, Math.min(raw, max));
    };

    const snapIfInCloneZone = () => {
        const { step, pv } = metrics();
        const count = realCount();
        const tailSnapAt = (pv + count) * step;
        const headSnapAt = pv * step;

        if (currentX >= tailSnapAt - 1) {
            applyX(currentX - count * step);
        } else if (currentX < headSnapAt - 1) {
            applyX(currentX + count * step);
        }
    };

    const layout = () => {
        rebuildClones();
        const { cardW } = metrics();
        allItems().forEach((card) => {
            card.style.flex = `0 0 ${cardW}px`;
            card.style.width = `${cardW}px`;
            card.style.maxWidth = `${cardW}px`;
        });
    };

    let currentX = 0;

    const applyX = (x) => {
        currentX = x;
        track.style.transition = 'none';
        track.style.transform = `translate3d(-${x}px, 0, 0)`;
    };

    const cancelAnim = () => {
        if (animRaf) {
            cancelAnimationFrame(animRaf);
            animRaf = null;
        }
    };

    const finishScroll = () => {
        isAnimating = false;
        cancelAnim();
        queueAutoplay();
    };

    const animateTo = (targetX, smooth, done) => {
        cancelAnim();
        const startX = currentX;
        const distance = targetX - startX;

        if (!smooth || Math.abs(distance) < 2) {
            applyX(targetX);
            isAnimating = false;
            done?.();
            return;
        }

        isAnimating = true;
        const start = performance.now();

        const tick = (now) => {
            const t = Math.min((now - start) / SCROLL_MS, 1);
            const eased = 1 - Math.pow(1 - t, 3);
            applyX(startX + distance * eased);
            if (t < 1) {
                animRaf = requestAnimationFrame(tick);
                return;
            }
            applyX(targetX);
            animRaf = null;
            done?.();
        };
        animRaf = requestAnimationFrame(tick);
    };

    const updateNavButtons = () => {
        const max = maxPage();
        const disabled = !canSlide();
        if (prevBtn) prevBtn.disabled = disabled;
        if (nextBtn) nextBtn.disabled = disabled;
    };

    const updateProgress = () => {
        updateNavButtons();
        if (!progress) return;
        const max = maxIndex();
        if (max <= 0) {
            progress.style.width = '100%';
            progress.style.marginLeft = '0%';
            return;
        }
        const barWidth = 100 / (max + 1);
        progress.style.width = `${barWidth}%`;
        progress.style.marginLeft = `${(cardIndex / max) * (100 - barWidth)}%`;
    };

    const markActiveCards = (leftIndex) => {
        const { pv } = metrics();
        const end = leftIndex + pv - 1;
        realItems().forEach((card, i) => {
            card.classList.toggle('is-slide-active', i >= leftIndex && i <= end);
        });
    };

    const syncCarouselState = () => {
        updateProgress();
        markActiveCards(cardIndex);
    };

    const canSlide = () => realCount() > perView();

    const canAutoplay = () => (
        !prefersReducedMotion
        && !isPaused
        && isVisible
        && !isHovered
        && !document.hidden
        && canSlide()
        && !isAnimating
    );

    const queueAutoplay = () => {
        if (autoplayTimer) clearTimeout(autoplayTimer);
        if (!canAutoplay()) return;
        autoplayTimer = setTimeout(() => {
            autoplayTimer = null;
            go(1);
        }, AUTOPLAY_MS);
    };

    const go = (delta) => {
        if (!canSlide() || isAnimating) return false;
        if (autoplayTimer) clearTimeout(autoplayTimer);

        const { step } = metrics();
        const targetX = currentX + (delta > 0 ? step : -step);

        animateTo(targetX, true, () => {
            snapIfInCloneZone();
            cardIndex = indexFromX();
            syncCarouselState();
            finishScroll();
        });
        return true;
    };

    const clearAutoplay = () => {
        if (!autoplayTimer) return;
        clearTimeout(autoplayTimer);
        autoplayTimer = null;
    };

    const stopAutoplay = () => {
        clearAutoplay();
        isPaused = true;
    };

    const startAutoplay = () => {
        isPaused = false;
        queueAutoplay();
    };

    const pauseAfterInteract = () => {
        stopAutoplay();
        if (resumeTimer) clearTimeout(resumeTimer);
        resumeTimer = setTimeout(startAutoplay, PAUSE_AFTER_INTERACT_MS);
    };

    const refresh = () => {
        const savedIndex = cardIndex;
        layout();
        cardIndex = Math.min(savedIndex, maxIndex());
        applyX(indexOffset(cardIndex));
        syncCarouselState();
    };

    prevBtn?.addEventListener('click', () => {
        go(-1);
        pauseAfterInteract();
    });

    nextBtn?.addEventListener('click', () => {
        go(1);
        pauseAfterInteract();
    });

    let touchStartX = 0;
    let touchStartY = 0;
    viewport.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].clientX;
        touchStartY = e.changedTouches[0].clientY;
    }, { passive: true });

    viewport.addEventListener('touchend', (e) => {
        const dx = touchStartX - e.changedTouches[0].clientX;
        const dy = touchStartY - e.changedTouches[0].clientY;
        if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) {
            if (go(dx > 0 ? 1 : -1)) pauseAfterInteract();
        }
    }, { passive: true });

    viewport.addEventListener('mouseenter', () => {
        isHovered = true;
        clearAutoplay();
    });
    viewport.addEventListener('mouseleave', () => {
        isHovered = false;
        queueAutoplay();
    });

    let resizeTimer = null;
    const onResize = () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            if (!isAnimating) refresh();
        }, 100);
    };
    window.addEventListener('resize', onResize);
    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => {
            if (!isAnimating) onResize();
        }).observe(viewport);
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearAutoplay();
        else queueAutoplay();
    });

    const markInView = () => {
        section?.classList.add('is-visible');
        track.classList.add('is-ready');
        isVisible = true;
        refresh();
        queueAutoplay();
    };

    const visibilityTarget = section || viewport;
    const visibilityObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) markInView();
            else {
                isVisible = false;
                clearAutoplay();
            }
        });
    }, { threshold: 0.08, rootMargin: '40px 0px' });
    visibilityObserver.observe(visibilityTarget);

    const boot = () => {
        layout();
        cardIndex = 0;
        applyX(indexOffset(0));
        syncCarouselState();
        track.classList.add('is-ready');
        const rect = visibilityTarget.getBoundingClientRect();
        if (rect.top < window.innerHeight && rect.bottom > 0) {
            isVisible = true;
            queueAutoplay();
        }
    };

    if (document.readyState === 'complete') {
        requestAnimationFrame(() => requestAnimationFrame(boot));
    } else {
        window.addEventListener('load', () => requestAnimationFrame(() => requestAnimationFrame(boot)), { once: true });
    }
}

if (pageConfig.layananCarousel) {
    initInfiniteCarousel({
        sectionSelector: '.layanan-section',
        viewportId: 'layananCarouselViewport',
        trackId: 'layananCarousel',
        prevId: 'layananPrev',
        nextId: 'layananNext',
        progressSelector: '#layananProgress span',
        cardClass: 'layanan-card',
    });
}

if (pageConfig.packagesCarousel) {
    initInfiniteCarousel({
        sectionSelector: '.packages-section',
        viewportId: 'packagesCarouselViewport',
        trackId: 'packagesCarousel',
        prevId: 'packagesPrev',
        nextId: 'packagesNext',
        progressSelector: '#packagesProgress span',
        cardClass: 'package-card',
    });
}


document.querySelectorAll('.pricing-premium').forEach((el) => {
    const premiumObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                premiumObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });
    premiumObserver.observe(el);
});
