{{--
    Reception / Administration switch. Administrators work on both panels with the
    same sign-in; employees only have the front desk, so they never see it.
--}}
@if (auth()->user()?->isAdministrator())
    @php
        $current = filament()->getCurrentPanel()?->getId();
        $panels = [
            'office' => ['label' => __('app.navigation.office'), 'icon' => 'heroicon-m-computer-desktop'],
            'admin' => ['label' => __('app.navigation.groups.administration'), 'icon' => 'heroicon-m-cog-6-tooth'],
        ];
    @endphp

    <nav class="jf-panel-switch" aria-label="{{ __('app.navigation.panel_switch') }}">
        @foreach ($panels as $id => $panel)
            <a
                href="{{ filament()->getPanel($id)->getUrl() }}"
                @class(['jf-panel-switch-item', 'jf-active' => $current === $id])
                @if ($current === $id) aria-current="page" @endif
            >
                <x-filament::icon :icon="$panel['icon']" class="jf-panel-switch-icon" />
                <span>{{ $panel['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
