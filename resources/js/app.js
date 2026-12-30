/** @studio Daniel-OD · https://github.com/Daniel-OD/Julius-Fitness-Gym */
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

function initThemeToggles() {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });
    });
}

function initSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const openButtons = document.querySelectorAll('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!sidebar) {
        return;
    }

    const desktopQuery = window.matchMedia('(min-width: 1024px)');

    const open = () => {
        if (desktopQuery.matches) {
            return;
        }

        sidebar.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const close = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    openButtons.forEach((btn) => btn.addEventListener('click', open));
    closeButtons.forEach((btn) => btn.addEventListener('click', close));
    backdrop?.addEventListener('click', close);

    desktopQuery.addEventListener('change', (event) => {
        if (event.matches) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

function initDropdowns() {
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const trigger = dropdown.querySelector('[data-dropdown-trigger]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');

        if (!trigger || !menu) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            menu.classList.toggle('hidden');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            menu.classList.add('hidden');
        });
    });
}

function initFormSubmitGuard() {
    document.querySelectorAll('form[data-jf-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitButtons = form.querySelectorAll('[type="submit"], button[data-jf-submit]');

            submitButtons.forEach((button) => {
                if (button.disabled) {
                    return;
                }

                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.dataset.jfLoading = 'true';

                if (!button.querySelector('[data-jf-spinner]')) {
                    const spinner = document.createElement('span');
                    spinner.dataset.jfSpinner = '';
                    spinner.className = 'inline-flex';
                    spinner.innerHTML =
                        '<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 14.93-4.24"></path></svg>';
                    button.prepend(spinner);
                }
            });
        });
    });
}

function initInstallApp() {
    const installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const agent = window.navigator.userAgent;
    // iPadOS identifies itself as a Mac, but it has a touch screen.
    const isIos = /iPhone|iPad|iPod/.test(agent) || (/Macintosh/.test(agent) && window.navigator.maxTouchPoints > 1);
    const platform = isIos ? 'ios' : /Android/.test(agent) ? 'android' : null;
    // Other iOS browsers keep their share button elsewhere.
    const isIphoneSafari = /iPhone/.test(agent) && /Version\/.+Safari/.test(agent);

    if (installed || !platform) {
        return;
    }

    document.querySelectorAll('[data-install-app]').forEach((wrapper) => {
        const dialog = wrapper.querySelector('[data-install-app-dialog]');

        wrapper.hidden = false;
        dialog.querySelector(`[data-install-app-steps="${platform}"]`).hidden = false;

        if (isIphoneSafari) {
            dialog.querySelector('[data-install-app-arrow]').removeAttribute('hidden');
            // Sit just above the toolbar, leaving room for the arrow.
            dialog.style.marginBottom = '3.5rem';
        }

        wrapper.querySelector('[data-install-app-button]').addEventListener('click', async () => {
            const prompt = window.jfInstallPrompt;

            if (!prompt) {
                dialog.showModal();

                return;
            }

            // Chrome allows each saved offer to be shown only once.
            window.jfInstallPrompt = null;
            await prompt.prompt();
        });
    });

    window.addEventListener('appinstalled', () => {
        document.querySelectorAll('[data-install-app]').forEach((wrapper) => {
            wrapper.hidden = true;
        });
    });
}

function initEmailConfirm() {
    document.querySelectorAll('form[data-confirm-email]').forEach((form) => {
        const dialog = document.getElementById(form.dataset.confirmEmail);
        const input = form.querySelector('input[type="email"]');

        // Without <dialog> support the form submits as usual.
        if (!input || typeof dialog?.showModal !== 'function') {
            return;
        }

        const send = dialog.querySelector('[data-confirm-email-send]');

        // Runs only after the browser's own field validation has passed.
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            dialog.querySelector('[data-confirm-email-address]').textContent = input.value.trim();
            send.disabled = false;
            dialog.showModal();
        });

        send.addEventListener('click', () => {
            send.disabled = true;
            form.submit();
        });

        dialog.querySelector('[data-confirm-email-edit]').addEventListener('click', () => {
            dialog.close();
            input.focus();
        });

        // The browser can restore this page from its cache with the dialog still open.
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                dialog.close();
            }
        });
    });
}

function initReveal() {
    const revealElements = document.querySelectorAll('.jf-reveal');

    if (revealElements.length === 0) {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion) {
        revealElements.forEach((el) => el.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    revealElements.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggles();
    initSidebar();
    initDropdowns();
    initFormSubmitGuard();
    initEmailConfirm();
    initReveal();
    initInstallApp();
});
