@vite('resources/js/desk-scanner.js')
<div id="desk-scanner" hidden data-url="{{ route('reception.desk-scan') }}"
    data-offline="{{ __('app.kiosk.desk_offline') }}" data-reload="{{ __('app.kiosk.desk_reload') }}"></div>
