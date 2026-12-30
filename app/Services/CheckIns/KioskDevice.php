<?php

namespace App\Services\CheckIns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The single screen next to the gym's QR reader. Staff activate it once from
 * the tablet itself; it then holds a secret cookie and needs no account.
 * Activating another screen replaces it.
 */
class KioskDevice
{
    public const string COOKIE = 'jf_kiosk';

    private const string FILE = 'check-in-kiosk.json';

    /**
     * @return string The secret to keep on the activated screen.
     */
    public function activate(): string
    {
        $secret = Str::random(64);

        Storage::disk('local')->put(self::FILE, (string) json_encode([
            'hash' => hash('sha256', $secret),
            'activated_at' => now()->toIso8601String(),
        ]));

        return $secret;
    }

    public function deactivate(): void
    {
        Storage::disk('local')->delete(self::FILE);
    }

    public function isActivated(): bool
    {
        return $this->storedHash() !== null;
    }

    public function matches(mixed $secret): bool
    {
        $hash = $this->storedHash();

        return $hash !== null && is_string($secret) && hash_equals($hash, hash('sha256', $secret));
    }

    private function storedHash(): ?string
    {
        $data = json_decode((string) Storage::disk('local')->get(self::FILE), true);

        return is_array($data) && is_string($data['hash'] ?? null) ? $data['hash'] : null;
    }
}
