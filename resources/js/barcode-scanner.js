/**
 * window.scanBarcode() opens the camera over the page and resolves with the first
 * barcode read, or null when closed. Safari has no built-in barcode reader, so the
 * decoder is bundled and loaded on first use.
 */
window.scanBarcode = function () {
    const labels = document.getElementById('barcode-scanner-labels')?.dataset ?? {};

    return new Promise((resolve) => {
        const overlay = document.createElement('div');
        overlay.style.cssText =
            'position:fixed;inset:0;z-index:2147483647;background:#000;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;padding:1rem;color:#fff;text-align:center';
        // Filament modals trap focus and close on outside clicks; keep events inside the overlay.
        ['click', 'mousedown', 'pointerdown'].forEach((type) => overlay.addEventListener(type, (event) => event.stopPropagation()));

        const video = document.createElement('video');
        video.setAttribute('playsinline', '');
        video.muted = true;
        video.style.cssText = 'width:100%;max-width:32rem;max-height:70vh;border-radius:.75rem';

        const message = document.createElement('p');
        message.textContent = labels.hint ?? '';

        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = labels.close ?? '×';
        close.style.cssText = 'background:#fff;color:#000;border-radius:.75rem;padding:.75rem 2rem;font-weight:600';

        overlay.append(video, message, close);
        // Inside an open <dialog> or modal the overlay has to live there to stay clickable.
        (document.activeElement?.closest('dialog') ?? document.body).append(overlay);

        let controls = null;
        let done = false;

        const finish = (code) => {
            if (done) {
                return;
            }

            done = true;
            controls?.stop();
            overlay.remove();
            resolve(code);
        };

        close.addEventListener('click', () => finish(null));

        (async () => {
            const [{ BrowserMultiFormatReader }, { BarcodeFormat, DecodeHintType }] = await Promise.all([
                import('@zxing/browser'),
                import('@zxing/library'),
            ]);

            const hints = new Map([
                [
                    DecodeHintType.POSSIBLE_FORMATS,
                    [BarcodeFormat.EAN_13, BarcodeFormat.EAN_8, BarcodeFormat.UPC_A, BarcodeFormat.UPC_E, BarcodeFormat.CODE_128],
                ],
                [DecodeHintType.TRY_HARDER, true],
            ]);

            const reader = new BrowserMultiFormatReader(hints, { delayBetweenScanAttempts: 150 });
            const started = await reader.decodeFromConstraints(
                { video: { facingMode: 'environment', width: { ideal: 1280 } }, audio: false },
                video,
                (result) => result && finish(result.getText()),
            );

            if (done) {
                started.stop();
            } else {
                controls = started;
            }
        })().catch(() => {
            message.textContent = labels.error ?? '';
        });
    });
};
