<?php

namespace App\Http\Middleware;

use App\Domain\Shared\Contracts\CurrentSchool;
use Closure;
use Illuminate\Http\Request;

class SetCurrentSchoolFromUser
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        if ($user && $user->school_id !== null) {
            app(CurrentSchool::class)->set($user->school_id);
        }

        return $next($request);
    }
}
