@props(['name'])

@php
    $paths = [
        'home' => 'M3 10.5 12 3l9 7.5M5 9v11a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9',
        'calendar' => 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z',
        'qr' => 'M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h3v3h-3v-3Zm3 3h3v3h-3v-3Z',
        'bag' => 'M5 8h14l-1 12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1L5 8Zm4 3V7a3 3 0 0 1 6 0v4',
        'dumbbell' => 'M6 7v10M3 9.5v5M18 7v10M21 9.5v5M6 12h12',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0',
        'lock' => 'M7 11V8a5 5 0 0 1 10 0v3M6 11h12a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-8a1 1 0 0 1 1-1Z',
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6',
        'ticket' => 'M4 6h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4V6Zm10 0v12',
        'logout' => 'M14 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 8l-4 4 4 4m-4-4h9',
        'theme' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 0v18',
        'chevron-left' => 'm14 6-6 6 6 6',
        'chevron-right' => 'm10 6 6 6-6 6',
        'chevron-down' => 'm6 9 6 6 6-6',
        'download' => 'M12 4v11m-5-5 5 5 5-5M5 20h14',
        'print' => 'M7 8V3h10v5M7 17H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-3M7 14h10v7H7v-7Z',
        'close' => 'M6 6l12 12M18 6 6 18',
        'minus' => 'M5 12h14',
        'plus' => 'M12 5v14M5 12h14',
        'check' => 'm5 13 4 4L19 7',
        'alert' => 'M12 9v4m0 4h.01M10.3 4.3 2.6 18a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0Z',
        'mail' => 'M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm-1 2 9 6 9-6',
    ];
@endphp

<svg {{ $attributes->class(['shrink-0', 'h-5 w-5' => ! preg_match('/(^|\s)h-\d/', (string) $attributes->get('class'))]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="{{ $paths[$name] ?? $paths['alert'] }}" />
</svg>
