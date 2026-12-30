<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Services\CheckIns\KioskDevice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class KioskSetupController extends Controller
{
    public function __construct(
        private readonly KioskDevice $device,
    ) {}

    public function show(): View
    {
        return view('kiosk.setup', ['isActivated' => $this->device->isActivated()]);
    }

    /**
     * Turn the device in hand into the scan screen and sign the staff member
     * out of it, so nothing else is reachable from the screen.
     */
    public function activate(Request $request): RedirectResponse
    {
        Cookie::queue(Cookie::forever(KioskDevice::COOKIE, $this->device->activate(), sameSite: 'lax'));

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('kiosk.show');
    }

    public function deactivate(): RedirectResponse
    {
        $this->device->deactivate();

        return redirect()->route('reception.kiosk')->with('status', __('app.kiosk.deactivated'));
    }
}
