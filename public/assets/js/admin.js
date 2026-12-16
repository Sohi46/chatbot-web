/**
 * Teleport.Net Admin Panel
 */
document.addEventListener('DOMContentLoaded', () => {
    const STORAGE_KEY = 'teleport_sidebar';
    const SCROLL_KEY = 'teleport_sidebar_scroll';
    const MOBILE_BP = 992;
    const root = document.documentElement;
    const sidebar = document.getElementById('sidebar');
    const sidebarNav = document.getElementById('sidebarNav');
    const overlay = document.getElementById('sidebarOverlay');
    const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');

    const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');

    const isMobile = () => window.innerWidth < MOBILE_BP;
    const isCollapsed = () => root.classList.contains('sidebar-collapsed');

    function setSidebarOpenBtnExpanded(open) {
        if (!sidebarOpenBtn) return;
        sidebarOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        sidebarOpenBtn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    }

    function setCollapsed(collapsed) {
        root.classList.toggle('sidebar-collapsed', collapsed);
        try {
            localStorage.setItem(STORAGE_KEY, collapsed ? 'collapsed' : 'expanded');
        } catch (e) {}
        updateCollapseBtn();
    }

    function closeMobile() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
        root.classList.remove('sidebar-mobile-open');
        setSidebarOpenBtnExpanded(false);
    }

    function openMobile() {
        sidebar?.classList.add('open');
        overlay?.classList.add('show');
        root.classList.add('sidebar-mobile-open');
        setSidebarOpenBtnExpanded(true);
    }

    function updateCollapseBtn() {
        if (!sidebarCollapseBtn) return;
        const collapsed = isCollapsed();
        sidebarCollapseBtn.setAttribute('aria-label', collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
        sidebarCollapseBtn.setAttribute('judul', collapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
    }

    function saveSidebarScroll() {
        if (!sidebarNav) return;
        try {
            sessionStorage.setItem(SCROLL_KEY, String(sidebarNav.scrollTop));
        } catch (e) {}
    }

    function restoreSidebarScroll() {
        if (!sidebarNav) return;

        const applyScroll = () => {
            const activeItem = sidebarNav.querySelector('.nav-item.active');
            if (activeItem) {
                activeItem.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                return;
            }

            try {
                const saved = sessionStorage.getItem(SCROLL_KEY);
                if (saved !== null) {
                    sidebarNav.scrollTop = parseInt(saved, 10) || 0;
                }
            } catch (e) {}
        };

        applyScroll();
        requestAnimationFrame(applyScroll);
    }

    restoreSidebarScroll();

    sidebarCollapseBtn?.addEventListener('click', () => {
        if (!isMobile()) setCollapsed(!isCollapsed());
    });

    sidebarOpenBtn?.addEventListener('click', () => {
        if (!isMobile()) return;
        if (sidebar?.classList.contains('open')) {
            closeMobile();
        } else {
            openMobile();
        }
    });

    overlay?.addEventListener('click', closeMobile);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isMobile()) closeMobile();
    });

    sidebar?.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', () => {
            saveSidebarScroll();
            if (isMobile()) closeMobile();
        });
    });

    window.addEventListener('beforeunload', saveSidebarScroll);

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeMobile();
            try {
                if (localStorage.getItem(STORAGE_KEY) === 'collapsed') {
                    root.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        } else {
            root.classList.remove('sidebar-collapsed');
        }
        updateCollapseBtn();
    });

    updateCollapseBtn();

    // Live clock
    const clockEl = document.getElementById('clockText');
    if (clockEl) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const updateClock = () => {
            const now = new Date();
            clockEl.textContent = `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}, ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        };
        updateClock();
        setInterval(updateClock, 30000);
    }

    // Auto-hide alerts
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });

    // Stagger card entrance
    document.querySelectorAll('.page-content > .card, .page-content > .stats-grid, .page-content > .dashboard-grid, .page-content > .settings-grid, .page-content > .page-header').forEach((el, i) => {
        el.style.animationDelay = `${i * 0.05}s`;
        el.classList.add('animate-in');
    });
});
