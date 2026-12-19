const sidebarPreferenceKey = 'ebursary-sidebar-collapsed';

try {
    if (window.localStorage.getItem(sidebarPreferenceKey) === 'true') {
        document.documentElement.classList.add('sidebar-collapsed');
    }
} catch {
    // The sidebar remains usable when browser storage is unavailable.
}

document.addEventListener('DOMContentLoaded', () => {
    const accountTrigger = document.getElementById('dashboardAccountTrigger');
    const accountMenu = document.getElementById('dashboardAccountMenu');

    if (accountTrigger && accountMenu) {
        const closeAccountMenu = (restoreFocus = false) => {
            accountMenu.hidden = true;
            accountTrigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                accountTrigger.focus();
            }
        };

        accountTrigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = accountTrigger.getAttribute('aria-expanded') !== 'true';
            accountMenu.hidden = !open;
            accountTrigger.setAttribute('aria-expanded', String(open));
        });

        accountMenu.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        document.addEventListener('click', () => closeAccountMenu());
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !accountMenu.hidden) {
                closeAccountMenu(true);
            }
        });
    }

    const sidebar = document.getElementById('dashboardSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const menuButton = document.getElementById('sidebarMenuButton');
    const overlay = document.getElementById('sidebarOverlay');
    const mobileQuery = window.matchMedia('(max-width: 760px)');

    if (sidebar && sidebarToggle && menuButton && overlay) {
        const setMobileOpen = (open, restoreFocus = false) => {
            document.body.classList.toggle('sidebar-mobile-open', open);
            sidebar.setAttribute('aria-hidden', String(!open && mobileQuery.matches));
            menuButton.setAttribute('aria-expanded', String(open));
            menuButton.setAttribute(
                'aria-label',
                open ? 'Close navigation menu' : 'Open navigation menu'
            );
            menuButton.title = open
                ? 'Close navigation menu'
                : 'Open navigation menu';
            sidebarToggle.setAttribute('aria-expanded', String(open));
            sidebarToggle.setAttribute(
                'aria-label',
                open ? 'Close navigation menu' : 'Open navigation menu'
            );
            sidebarToggle.title = open
                ? 'Close navigation menu'
                : 'Open navigation menu';

            if (open) {
                const firstLink = sidebar.querySelector('.sidebar-link[href]');
                (firstLink || sidebarToggle).focus();
            } else if (restoreFocus) {
                menuButton.focus();
            }
        };

        const updateSidebarMode = () => {
            if (mobileQuery.matches) {
                setMobileOpen(false);
                return;
            }

            document.body.classList.remove('sidebar-mobile-open');
            sidebar.setAttribute('aria-hidden', 'false');
            menuButton.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute(
                'aria-expanded',
                String(!document.documentElement.classList.contains('sidebar-collapsed'))
            );
            sidebarToggle.setAttribute(
                'aria-label',
                document.documentElement.classList.contains('sidebar-collapsed')
                    ? 'Expand sidebar'
                    : 'Collapse sidebar'
            );
            sidebarToggle.title = document.documentElement.classList.contains('sidebar-collapsed')
                ? 'Expand sidebar'
                : 'Collapse sidebar';
        };

        menuButton.addEventListener('click', () => {
            setMobileOpen(!document.body.classList.contains('sidebar-mobile-open'));
        });

        sidebarToggle.addEventListener('click', () => {
            if (mobileQuery.matches) {
                setMobileOpen(false, true);
                return;
            }

            const collapsed = document.documentElement.classList.toggle(
                'sidebar-collapsed'
            );
            sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
            sidebarToggle.setAttribute(
                'aria-label',
                collapsed ? 'Expand sidebar' : 'Collapse sidebar'
            );
            sidebarToggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

            try {
                window.localStorage.setItem(
                    sidebarPreferenceKey,
                    String(collapsed)
                );
            } catch {
                // Persistence is optional; the current page state still changes.
            }
        });

        overlay.addEventListener('click', () => {
            setMobileOpen(false, true);
        });

        sidebar.querySelectorAll('.sidebar-link[href]').forEach((link) => {
            link.addEventListener('click', () => {
                if (mobileQuery.matches) {
                    setMobileOpen(false);
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.body.classList.contains('sidebar-mobile-open')) {
                setMobileOpen(false, true);
            }
        });

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', updateSidebarMode);
        } else {
            mobileQuery.addListener(updateSidebarMode);
        }

        updateSidebarMode();
    }

    // Animate dashboard sections as they enter the screen.
    const sections = document.querySelectorAll(
        '.dashboard-section, .welcome-banner'
    );

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries, currentObserver) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        currentObserver.unobserve(entry.target);
                    }
                });
            },
            {
                threshold: 0.12
            }
        );

        sections.forEach((section) => {
            section.classList.add('reveal');
            observer.observe(section);
        });
    } else {
        sections.forEach((section) => {
            section.classList.add('is-visible');
        });
    }

    // Prevent accidental repeated logout submissions.
    document.querySelectorAll('form[action="/logout"]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.textContent = 'Signing out...';
            }
        });
    });
});
