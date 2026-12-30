<div
    x-data="{ theme: null }"
    x-init="
        $watch('theme', () => {
            $dispatch('theme-changed', theme)
        })

        theme = localStorage.getItem('theme') || @js(filament()->getDefaultThemeMode()->value)
    "
    class="fi-theme-switcher"
>
    <x-filament-panels::theme-switcher.button
        :icon="\Filament\Support\Icons\Heroicon::Sun"
        theme="light"
    />

    <x-filament-panels::theme-switcher.button
        :icon="\Filament\Support\Icons\Heroicon::Moon"
        theme="dark"
    />

    @livewire(\App\Filament\Livewire\AdminGuideToggle::class, key('admin-guide-toggle'))
</div>

{{-- Shown by staff-install.js when this browser can still install the staff app. --}}
<div class="jf-install-entry">
    <button type="button" class="jf-install-button" data-staff-install-button>
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::ArrowDownTray" />
        <span>{{ __('app.staff_app.button') }}</span>
    </button>
</div>
