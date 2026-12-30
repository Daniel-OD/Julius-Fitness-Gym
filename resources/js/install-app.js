export function installContext() {
    const installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const agent = window.navigator.userAgent;
    // iPadOS identifies itself as a Mac, but it has a touch screen.
    const isIos = /iPhone|iPad|iPod/.test(agent) || (/Macintosh/.test(agent) && window.navigator.maxTouchPoints > 1);

    return {
        installed,
        platform: isIos ? 'ios' : /Android/.test(agent) ? 'android' : null,
        // Other iOS browsers keep their share button elsewhere.
        isIphoneSafari: /iPhone/.test(agent) && /Version\/.+Safari/.test(agent),
    };
}

export function prepareDialog(dialog, { platform, isIphoneSafari }) {
    if (platform) {
        dialog.querySelector(`[data-install-app-steps="${platform}"]`).hidden = false;
    }

    if (isIphoneSafari) {
        dialog.querySelector('[data-install-app-arrow]').removeAttribute('hidden');
        // Sit just above the toolbar, leaving room for the arrow.
        dialog.style.marginBottom = '3.5rem';
    }
}

export async function offerInstall(dialog) {
    const prompt = window.jfInstallPrompt;

    if (!prompt) {
        dialog.showModal();

        return;
    }

    // Chrome allows each saved offer to be shown only once.
    window.jfInstallPrompt = null;
    await prompt.prompt();
}

export function initInstallApp() {
    const context = installContext();

    if (context.installed || !context.platform) {
        return;
    }

    document.querySelectorAll('[data-install-app]').forEach((wrapper) => {
        const dialog = wrapper.querySelector('[data-install-app-dialog]');

        wrapper.hidden = false;
        prepareDialog(dialog, context);
        wrapper.querySelector('[data-install-app-button]').addEventListener('click', () => offerInstall(dialog));
    });

    window.addEventListener('appinstalled', () => {
        document.querySelectorAll('[data-install-app]').forEach((wrapper) => {
            wrapper.hidden = true;
        });
    });
}
