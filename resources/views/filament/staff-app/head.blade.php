{{-- Staff pages install as their own app, separate from the member one (head-meta partial). --}}
<link rel="manifest" href="{{ asset('staff.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('images/app/staff-apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ __('app.staff_app.name') }}">

<script>
    // Chrome may offer installation before the module runs, so keep the offer for the install button.
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        window.jfInstallPrompt = event;
    });
</script>
