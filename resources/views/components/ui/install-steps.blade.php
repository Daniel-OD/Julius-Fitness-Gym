@php
    // Safari's own icons, in step order, so members can match them on screen.
    $iosIcons = [
        'M5 12h.01M12 12h.01M19 12h.01',
        'M12 15V3m0 0L8 7m4-4 4 4M8 10H6a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-2',
        'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Zm5 5v8m-4-4h8',
    ];
@endphp

@foreach (['ios', 'android'] as $platform)
    <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300"
        data-install-app-steps="{{ $platform }}" hidden>
        @foreach (trans('public.install.'.$platform) as $step)
            <li>
                {{ $step }}
                @if ($platform === 'ios' && isset($iosIcons[$loop->index]))
                    <svg class="ml-1 inline-block h-6 w-6 rounded-md bg-zinc-100 p-1 align-middle text-zinc-900 dark:bg-white/10 dark:text-white"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="{{ $iosIcons[$loop->index] }}" />
                    </svg>
                @endif
            </li>
        @endforeach
    </ol>
@endforeach
