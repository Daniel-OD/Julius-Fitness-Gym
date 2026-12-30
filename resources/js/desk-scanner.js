/**
 * The USB QR reader "types" a member's code into whatever staff are doing. This
 * listens on every panel page, records the scan, puts the field back the way it
 * was and shows the answer in a corner without taking focus.
 */
const CODE = /(jg-\d+-\d+-[a-f0-9]{16}|https?:\/\/\S+\/checkin\/[a-z0-9]+)$/i;

// A reader types in a few milliseconds; a longer pause starts over.
const GAP_MS = 300;
const SAME_CODE_MS = 60000;
const SHOW_MS = 6000;

const state = { keys: [], timer: null, seen: new Map(), audio: null, hideTimer: null, swallowEnterUp: false };

function snapshot(el) {
    if (el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement) {
        return { el, value: el.value, start: el.selectionStart, end: el.selectionEnd };
    }

    if (el instanceof HTMLSelectElement) {
        return { el, index: el.selectedIndex };
    }

    return { el, editable: Boolean(el?.isContentEditable) };
}

function restore(before, typed) {
    const { el } = before;

    if (! el?.isConnected) {
        return;
    }

    if ('value' in before) {
        // Number fields keep rejected text on screen unless the value really changes.
        if (el.type === 'number') {
            el.value = '0';
        }

        el.value = before.value;

        try {
            el.setSelectionRange(before.start, before.end);
        } catch {
            // Number and email fields have no caret to restore.
        }

        el.dispatchEvent(new Event('input', { bubbles: true }));
    } else if ('index' in before) {
        if (el.selectedIndex !== before.index) {
            el.selectedIndex = before.index;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    } else if (before.editable) {
        for (let i = 0; i < typed; i++) {
            document.execCommand('delete');
        }
    }
}

/** Accepted rises, refused is a low buzz, "already recorded" is one short note. */
function beep(kind) {
    const notes = { ok: [[660, 0, 0.12], [990, 0.14, 0.2]], no: [[180, 0, 0.25], [150, 0.3, 0.35]], note: [[520, 0, 0.15]] };

    notes[kind].forEach(([frequency, delay, length]) => {
        const oscillator = state.audio.createOscillator();
        const gain = state.audio.createGain();
        oscillator.type = kind === 'no' ? 'square' : 'sine';
        oscillator.frequency.value = frequency;
        gain.gain.value = 0.15;
        oscillator.connect(gain).connect(state.audio.destination);
        oscillator.start(state.audio.currentTime + delay);
        oscillator.stop(state.audio.currentTime + delay + length);
    });
}

function show(color, message) {
    let box = document.getElementById('desk-scan-result');

    if (! box) {
        box = document.createElement('div');
        box.id = 'desk-scan-result';
        box.setAttribute('role', 'status');
        // Above Filament modals, and clicks pass through so none is closed or blocked.
        box.style.cssText =
            'position:fixed;right:1rem;bottom:1rem;z-index:2147483647;max-width:min(26rem,calc(100vw - 2rem));padding:1rem 1.25rem;border-radius:1rem;color:#fff;font-size:1.125rem;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.35);pointer-events:none';
        document.body.append(box);
    }

    box.style.background = { green: '#047857', yellow: '#b45309', red: '#b91c1c' }[color] ?? '#b91c1c';
    box.textContent = message;
    box.hidden = false;
    clearTimeout(state.hideTimer);
    state.hideTimer = setTimeout(() => (box.hidden = true), SHOW_MS);
}

async function record(code) {
    const config = document.getElementById('desk-scanner');
    const now = Date.now();

    // Some readers read the same screen twice.
    if (! config || now - (state.seen.get(code) ?? 0) < SAME_CODE_MS) {
        return;
    }

    state.seen.set(code, now);

    try {
        const response = await fetch(config.dataset.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ code }),
        });

        if (! response.ok) {
            state.seen.delete(code);
            show('red', config.dataset.reload);
            beep('no');

            return;
        }

        const data = await response.json();
        show(data.color, data.message);
        beep(data.accepted ? 'ok' : data.color === 'red' ? 'no' : 'note');
    } catch {
        state.seen.delete(code);
        show('red', config.dataset.offline);
        beep('no');
    }
}

/** Returns true when what was just typed is a member's code. */
function finish() {
    clearTimeout(state.timer);

    const match = state.keys.map((key) => key.char).join('').match(CODE);
    const keys = state.keys;
    state.keys = [];

    if (! match) {
        return false;
    }

    const code = match[1];
    const first = keys.length - code.length;

    restore(keys[first].before, code.length);
    record(code);

    return true;
}

function onKeyDown(event) {
    if (! document.getElementById('desk-scanner')) {
        return;
    }

    if (event.key === 'Shift' || event.key === 'CapsLock') {
        return;
    }

    if (event.key === 'Enter' || event.key === 'Tab') {
        if (finish()) {
            // The reader's Enter must not submit the form staff are filling in.
            event.preventDefault();
            event.stopImmediatePropagation();
            state.swallowEnterUp = event.key === 'Enter';
        }

        return;
    }

    if (event.key.length !== 1 || event.ctrlKey || event.metaKey) {
        state.keys = [];

        return;
    }

    // Browsers allow sound only after a key press or click.
    state.audio ??= new AudioContext();

    state.keys.push({ char: event.key, before: snapshot(event.target) });

    if (state.keys.length > 300) {
        state.keys.shift();
    }

    clearTimeout(state.timer);
    // For readers set up without the Enter suffix.
    state.timer = setTimeout(finish, GAP_MS);
}

function onKeyUp(event) {
    if (event.key === 'Enter' && state.swallowEnterUp) {
        state.swallowEnterUp = false;
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}

// Once per document, however many times Livewire swaps the page.
if (! window.deskScanner) {
    window.deskScanner = true;
    window.addEventListener('keydown', onKeyDown, true);
    window.addEventListener('keyup', onKeyUp, true);
}
