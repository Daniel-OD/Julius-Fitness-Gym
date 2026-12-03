@props([
    'followDevice' => false,
])

{{-- A theme picked with the toggle always wins. Without one, the member portal
     follows the device colour scheme and other pages stay dark. --}}
@if ($followDevice)
    <script>
        (function () {
            const device = window.matchMedia('(prefers-color-scheme: dark)');
            const apply = () => {
                const stored = localStorage.getItem('theme');
                const isDark = stored ? stored === 'dark' : device.matches;
                document.documentElement.classList.toggle('dark', isDark);
            };

            apply();
            device.addEventListener('change', apply);
        })();
    </script>
@else
    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const isDark = stored !== 'light';
            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>
@endif
