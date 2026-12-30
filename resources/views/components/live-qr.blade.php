@props(['svg', 'url'])

{{-- A QR code that renews itself. Hidden once stale, so an old one is never shown at the reader. --}}
<div {{ $attributes }} data-live-qr="{{ $url }}"
    data-expires-in="{{ app(\App\Services\CheckIns\CheckInCodeService::class)->secondsUntilRenewal() }}">
    {!! $svg !!}
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-live-qr]').forEach((box) => {
                let timer;
                let fetchedAt = Date.now();

                const plan = (seconds) => {
                    clearTimeout(timer);
                    timer = setTimeout(renew, seconds * 1000);
                };

                async function renew() {
                    try {
                        const response = await fetch(box.dataset.liveQr, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store',
                        });

                        if (! response.ok) {
                            throw new Error(response.status);
                        }

                        const data = await response.json();
                        box.innerHTML = data.svg;
                        box.style.opacity = '';
                        fetchedAt = Date.now();
                        plan(data.expires_in + 0.5);
                    } catch (error) {
                        if (Date.now() - fetchedAt > 45000) {
                            box.style.opacity = '0.15';
                        }
                        plan(3);
                    }
                }

                plan(Number(box.dataset.expiresIn) + 0.5);
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible') {
                        renew();
                    }
                });
            });
        });
    </script>
@endonce
