<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\SettingsRepository;
use App\Http\Requests\Api\V1\SettingsUpdateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings read/write endpoints.
 */
class SettingsController extends ApiController
{
    /**
     * Get the persisted settings JSON.
     */
    public function show(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'View:Settings');

        return response()->json([
            'data' => $this->withoutSecrets(app(SettingsRepository::class)->get()),
        ]);
    }

    /**
     * Update (merge) settings JSON.
     */
    public function update(SettingsUpdateRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'Update:Settings');
        $repo = app(SettingsRepository::class);
        $existing = $repo->get();
        $validated = $request->validated();

        $updated = array_replace_recursive($existing, $validated);

        $repo->put($updated);

        return response()->json([
            'data' => $this->withoutSecrets($repo->get()),
        ]);
    }

    /**
     * Blank the stored mail and WhatsApp credentials, which must never leave the server.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function withoutSecrets(array $settings): array
    {
        foreach (['smtp_password', 'resend_api_key'] as $key) {
            if (isset($settings['mail'][$key])) {
                $settings['mail'][$key] = '';
            }
        }

        foreach (['api_key', 'api_secret'] as $key) {
            if (isset($settings['notifications']['whatsapp'][$key])) {
                $settings['notifications']['whatsapp'][$key] = '';
            }
        }

        return $settings;
    }
}
