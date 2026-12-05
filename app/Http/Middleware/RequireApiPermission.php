<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Authorization\Enums\RoleEnum;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Symfony\Component\HttpFoundation\Response;

class RequireApiPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        // 1. Unauthenticated or inactive user
        if (! $user || ! $user->is_active) {
            return response()->json([
                'code' => 'permission_denied',
                'message' => __('Anda tidak memiliki izin untuk mengakses tindakan ini.'),
            ], 403);
        }

        // 2. Super admin bypasses permission checks (ACC-5)
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // 3. Check if user holds any of the required permissions
        $hasPermission = false;
        foreach ($permissions as $permission) {
            try {
                if ($user->can($permission) || $user->hasPermissionTo($permission)) {
                    $hasPermission = true;
                    break;
                }
            } catch (PermissionDoesNotExist) {
                // Permission not in DB
            }

            // Legacy backward-compatibility fallback if permissions table is not populated yet
            if (str_starts_with($permission, 'api.parent.') && ($user->isGuardian() || $user->tokenCan('parent:access'))) {
                $hasPermission = true;
                break;
            }

            if (str_starts_with($permission, 'api.teacher.') && ($user->isTeacher() || $user->tokenCan('teacher:access'))) {
                $hasPermission = true;
                break;
            }

            if (str_starts_with($permission, 'api.staff.') && ($user->isTeacher() || $user->isStaff() || $user->role === RoleEnum::Staff->value || $user->hasRole(RoleEnum::Staff->value))) {
                $hasPermission = true;
                break;
            }

            if (str_starts_with($permission, 'api.operator.') && ($user->isOperator() || $user->tokenCan('operator:scan'))) {
                $hasPermission = true;
                break;
            }
        }

        if (! $hasPermission) {
            // M4 / F1-37: Log-only mode check
            $isLogOnly = config('permission.api_log_only', false) || env('API_PERMISSION_LOG_ONLY', false);

            if ($isLogOnly) {
                Log::warning('API Permission would-be denial: User '.$user->id.' lacks ['.implode(', ', $permissions).'] on '.$request->method().' '.$request->path());

                return $next($request);
            }

            return response()->json([
                'code' => 'permission_denied',
                'message' => __('Anda tidak memiliki izin untuk melakukan tindakan ini.'),
                'required' => count($permissions) === 1 ? $permissions[0] : $permissions,
            ], 403);
        }

        return $next($request);
    }
}
