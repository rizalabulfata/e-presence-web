<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AddSchoolLogContextMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $schoolId = tenant_id();

        if ($schoolId !== null) {
            Log::withContext([
                'school_id' => $schoolId,
            ]);
        }

        return $next($request);
    }
}
