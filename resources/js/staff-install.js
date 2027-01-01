import { installContext, offerInstall, prepareDialog } from './install-app';

// The staff button lives in the account menu and its dialog at the end of the page.
const context = installContext();
const root = document.documentElement;
const dialog = () => document.getElementById('jf-staff-install');

// Phones always get the written steps. A computer gets the button only if the browser can install.
function showButton() {
    if (!context.installed && (context.platform || window.jfInstallPrompt)) {
        root.classList.add('jf-can-install');
    }
}

showButton();
window.addEventListener('beforeinstallprompt', showButton);
window.addEventListener('appinstalled', () => root.classList.remove('jf-can-install'));

let prepared = null;

document.addEventListener(
    'click',
    (event) => {
        if (!event.target.closest('[data-staff-install-button]') || !dialog()) {
            return;
        }

        if (prepared !== dialog()) {
            prepared = dialog();
            prepareDialog(prepared, context);
        }

        offerInstall(prepared);
    },
    true,
);
