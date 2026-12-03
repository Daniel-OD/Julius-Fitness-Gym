import jsQR from 'jsqr';

/**
 * Front-desk QR scanner: reads frames from the webcam, decodes member QR
 * codes with jsQR and posts them to the reception check-in endpoint.
 */
const root = document.getElementById('scanner-root');

if (root) {
    const video = document.getElementById('scanner-video');
    const canvas = document.getElementById('scanner-canvas');
    const overlay = document.getElementById('result-overlay');
    const statusEl = document.getElementById('scanner-status');
    const manualForm = document.getElementById('manual-form');
    const manualInput = document.getElementById('manual-code');
    const retryButton = document.getElementById('camera-retry');
    const announcer = document.getElementById('result-announcer');
    const recentBox = document.getElementById('recent-scans');
    const recentList = document.getElementById('recent-scans-list');

    const scanUrl = root.dataset.scanUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const DEDUPE_MS = 10000;
    const DECODE_INTERVAL_MS = 200;
    const RECENT_LIMIT = 5;

    let lastPayload = null;
    let lastPayloadAt = 0;
    let lastDecodeAt = 0;
    let busy = false;
    let hideTimer = null;

    const OVERLAY_STYLES = {
        green: 'bg-emerald-700/95',
        yellow: 'bg-amber-700/95',
        red: 'bg-red-700/95',
    };

    const DOT_STYLES = {
        green: 'bg-emerald-500',
        yellow: 'bg-amber-500',
        red: 'bg-red-500',
    };

    // Hardware scanners type into the manual field; keep it ready on devices with a keyboard.
    const hasFinePointer = window.matchMedia('(pointer: fine)').matches;

    function focusManualInput() {
        if (hasFinePointer) {
            manualInput.focus();
        }
    }

    function hideResult() {
        clearTimeout(hideTimer);
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
        busy = false;
        focusManualInput();
    }

    function addRecent(color, text) {
        const item = document.createElement('li');
        item.className = 'flex items-center gap-2';

        const dot = document.createElement('span');
        dot.className = `h-2.5 w-2.5 shrink-0 rounded-full ${DOT_STYLES[color]}`;

        const time = document.createElement('span');
        time.className = 'shrink-0 tabular-nums text-zinc-400';
        time.textContent = new Date().toLocaleTimeString(document.documentElement.lang, {
            hour: '2-digit',
            minute: '2-digit',
        });

        const label = document.createElement('span');
        label.className = 'truncate';
        label.textContent = text;

        item.append(dot, time, label);
        recentList.prepend(item);

        while (recentList.children.length > RECENT_LIMIT) {
            recentList.lastElementChild.remove();
        }

        recentBox.classList.remove('hidden');
    }

    function showResult(data) {
        const color = OVERLAY_STYLES[data.color] ? data.color : 'red';
        const memberName = data.member ? data.member.name : '';
        const message = data.message || '';

        overlay.classList.remove('hidden', ...Object.values(OVERLAY_STYLES));
        overlay.classList.add('flex', OVERLAY_STYLES[color]);

        overlay.querySelectorAll('[data-result-icon]').forEach((icon) => {
            icon.style.display = icon.dataset.resultIcon === color ? '' : 'none';
        });

        document.getElementById('result-member').textContent = memberName;
        document.getElementById('result-message').textContent = message;

        const plan = data.subscription && data.subscription.plan
            ? `${data.subscription.plan} · ${data.subscription.valid_until || ''}`
            : '';
        document.getElementById('result-plan').textContent = plan;

        announcer.textContent = [memberName, message, plan].filter(Boolean).join('. ');
        addRecent(color, memberName || message);

        clearTimeout(hideTimer);
        hideTimer = setTimeout(hideResult, color === 'green' ? 2500 : 3500);
    }

    /**
     * Responses without a traffic-light colour are request failures, not scan outcomes.
     * Validation errors (422) carry a localised message worth showing as is.
     */
    function failureMessage(status, data) {
        if (status === 401 || status === 419) {
            return root.dataset.sessionExpired;
        }

        if (status === 429) {
            return root.dataset.throttled;
        }

        if (status === 422 && data.message) {
            return data.message;
        }

        return root.dataset.requestFailed;
    }

    async function submitCode(code) {
        if (busy) {
            return false;
        }

        busy = true;

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ code }),
            });

            const data = await response.json().catch(() => ({}));

            showResult(data.color ? data : { color: 'red', message: failureMessage(response.status, data) });
        } catch (error) {
            // Let the same QR code be retried straight away.
            lastPayload = null;
            showResult({ color: 'red', message: root.dataset.requestFailed });
        }

        return true;
    }

    function scanFrame(timestamp) {
        if (!busy && video.readyState === video.HAVE_ENOUGH_DATA && timestamp - lastDecodeAt >= DECODE_INTERVAL_MS) {
            lastDecodeAt = timestamp;

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            const context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(video, 0, 0, canvas.width, canvas.height);

            const image = context.getImageData(0, 0, canvas.width, canvas.height);
            const result = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });

            if (result && result.data) {
                const now = Date.now();
                const isDuplicate = result.data === lastPayload && now - lastPayloadAt < DEDUPE_MS;

                if (!isDuplicate) {
                    lastPayload = result.data;
                    lastPayloadAt = now;
                    submitCode(result.data);
                }
            }
        }

        requestAnimationFrame(scanFrame);
    }

    async function startCamera() {
        retryButton.classList.add('hidden');

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' },
                audio: false,
            });

            video.srcObject = stream;
            await video.play();
            statusEl.textContent = root.dataset.scanning;
            requestAnimationFrame(scanFrame);
        } catch (error) {
            statusEl.textContent = root.dataset.cameraError;
            retryButton.classList.remove('hidden');
        }
    }

    manualForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const code = manualInput.value.trim();

        if (code !== '' && !busy) {
            manualInput.value = '';
            submitCode(code);
        }
    });

    overlay.addEventListener('click', hideResult);
    retryButton.addEventListener('click', startCamera);

    focusManualInput();
    startCamera();
}
