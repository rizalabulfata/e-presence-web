<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Authorization\Enums\ApiPermission;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeApiController extends Controller
{
    /**
     * Get current authenticated user profile, roles, capabilities, and context. (ACC-27)
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        // If super admin, capabilities include all permissions
        $capabilities = $user->isSuperAdmin()
            ? array_column(ApiPermission::cases(), 'value')
            : $user->getAllPermissions()->pluck('name')->values()->all();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'locale' => $user->locale ?? 'id',
                'address_preference' => $user->address_preference ?? $user->guardian?->address_preference ?? 'Ayah/Bunda',
                'is_active' => (bool) $user->is_active,
            ],
            'roles' => $user->getRoleNames()->values()->all(),
            'capabilities' => $capabilities,
            'person' => $user->person ? [
                'id' => $user->person->id,
                'name' => $user->person->name,
                'type' => $user->person->type,
                'identifier_number' => $user->person->identifier_number,
            ] : null,
            'guardian' => $user->guardian ? [
                'id' => $user->guardian->id,
                'name' => $user->guardian->name,
                'phone' => $user->guardian->phone,
            ] : null,
            'school' => $user->school ? [
                'id' => $user->school->id,
                'name' => $user->school->name,
                'code' => $user->school->code,
                'locale' => $user->school->locale,
                'timezone' => $user->school->timezone,
            ] : null,
            'locale' => $user->locale ?? 'id',
        ]);
    }

    /**
     * Update current authenticated user preferences. (ACC-27)
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'string', 'in:id,en'],
            'address_preference' => ['nullable', 'string', 'max:50'],
        ]);

        $user = $request->user();
        $updates = [];

        if (isset($validated['locale'])) {
            $updates['locale'] = $validated['locale'];
        }

        if (array_key_exists('address_preference', $validated)) {
            $updates['address_preference'] = $validated['address_preference'];
            if ($user->guardian) {
                $user->guardian->update(['address_preference' => $validated['address_preference']]);
            }
        }

        if (! empty($updates)) {
            $user->update($updates);
        }

        return response()->json([
            'message' => __('Preferensi berhasil diperbarui.'),
            'locale' => $user->locale,
            'address_preference' => $user->address_preference ?? 'Ayah/Bunda',
        ]);
    }
}
