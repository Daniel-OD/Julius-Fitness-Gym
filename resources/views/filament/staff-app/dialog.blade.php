@vite('resources/js/staff-install.js')

<dialog id="jf-staff-install" class="jf-install-dialog">
    <div class="jf-install-body">
        <h2>{{ __('app.staff_app.title') }}</h2>

        <x-ui.install-steps />

        <p class="jf-install-hint">{{ __('public.install.in_app_hint') }}</p>

        <form method="dialog">
            <button type="submit" class="jf-install-close">{{ __('public.install.close') }}</button>
        </form>
    </div>

    {{-- Points at Safari's ··· button, bottom right of an iPhone screen. --}}
    <svg class="jf-install-arrow" data-install-app-arrow hidden viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 4v16m0 0-6-6m6 6 6-6" />
    </svg>
</dialog>
