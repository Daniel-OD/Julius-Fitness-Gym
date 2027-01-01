import jsQR from 'jsqr';

/**
 * Self-service screen: takes codes from a keyboard-mode QR reader (it "types"
 * the code, usually followed by Enter) and from the camera, without any click.
 */
const root = document.getElementById('kiosk');

if (root) {
    const overlay = document.getElementById('kiosk-result');
    const photo = document.getElementById('kiosk-photo');
    const video = document.getElementById('kiosk-video');
    const canvas = document.getElementById('kiosk-canvas');

    const SAME_CODE_MS = 60000;
    const RESULT_MS = 4000;
    const TYPING_PAUSE_MS = 300;
    const STYLES = { green: 'bg-emerald-600', yellow: 'bg-amber-600', red: 'bg-red-600' };
    const ICONS = { green: '✅', yellow: '⚠️', red: '⛔' };

    const seen = new Map();
    let typed = '';
    let typingTimer;
    let busy = false;

    function show(color, message, photoUrl = null) {
        const style = STYLES[color] ? color : 'red';

        overlay.classList.remove('hidden', ...Object.values(STYLES));
        overlay.classList.add('flex', STYLES[style]);
        document.getElementById('kiosk-icon').textContent = ICONS[style];
        document.getElementById('kiosk-message').textContent = message;
        photo.classList.toggle('hidden', ! photoUrl);
        photo.src = photoUrl || '';

        setTimeout(() => {
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
            busy = false;
        }, RESULT_MS);
    }

    async function submit(code) {
        const now = Date.now();

        // A code left in front of the reader or camera is read over and over.
        if (busy || now - (seen.get(code) ?? 0) < SAME_CODE_MS) {
            return;
        }

        busy = true;

        try {
            const response = await fetch(root.dataset.scanUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ code }),
            });

            // The screen was turned off or moved to another device.
            if (response.status === 403) {
                window.location.reload();

                return;
            }

            if (! response.ok) {
                throw new Error(response.status);
            }

            const data = await response.json();
            seen.set(code, now);
            show(data.color, data.message, data.photo);
        } catch (error) {
            show('red', root.dataset.offline);
        }
    }

    function finishTyping() {
        clearTimeout(typingTimer);
        const code = typed.trim();
        typed = '';

        // Shorter than any real code: stray key presses.
        if (code.length >= 16) {
            submit(code);
        }
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            finishTyping();

            return;
        }

        if (event.key.length === 1 && ! event.ctrlKey && ! event.metaKey) {
            event.preventDefault();
            typed += event.key;
            clearTimeout(typingTimer);
            // For readers set up without the Enter suffix.
            typingTimer = setTimeout(finishTyping, TYPING_PAUSE_MS);
        }
    });

    let decodedAt = 0;

    function readFrame(timestamp) {
        if (! busy && video.readyState === video.HAVE_ENOUGH_DATA && timestamp - decodedAt >= 200) {
            decodedAt = timestamp;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            const context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(video, 0, 0);

            const image = context.getImageData(0, 0, canvas.width, canvas.height);
            const result = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });

            if (result?.data) {
                submit(result.data);
            }
        }

        requestAnimationFrame(readFrame);
    }

    // Without a camera, or without permission, the reader alone is enough.
    navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user' }, audio: false })
        .then(async (stream) => {
            video.srcObject = stream;
            video.classList.remove('hidden');
            await video.play();
            requestAnimationFrame(readFrame);
        })
        .catch(() => video.classList.add('hidden'));

    const stayAwake = () => navigator.wakeLock?.request('screen').catch(() => {});
    stayAwake();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            stayAwake();
        }
    });
}
