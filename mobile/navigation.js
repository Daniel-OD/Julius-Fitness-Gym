// The preview build sets this in eas.json to open the beta site.
export const START_URL = process.env.EXPO_PUBLIC_START_URL || 'https://www.juliusgym.ro/member/login';

const APP_HOSTS = ['juliusgym.ro', 'www.juliusgym.ro', 'beta.juliusgym.ro'];

/**
 * Whether a URL stays inside the app. Everything else (phone, email, WhatsApp,
 * other sites) is handed to the phone.
 */
export function staysInApp(url) {
    if (url === 'about:blank') {
        return true;
    }

    const match = /^https:\/\/([^/?#:]+)(?::443)?(?:[/?#]|$)/i.exec(url);

    return match !== null && APP_HOSTS.includes(match[1].toLowerCase());
}
