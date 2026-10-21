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
        if ($user) {
            if ($user->isSuperAdmin() && $request->hasSession() && $request->session()->has('current_school_id')) {
                app(CurrentSchool::class)->set((int) $request->session()->get('current_school_id'));
            } elseif ($user->school_id !== null) {
                app(CurrentSchool::class)->set($user->school_id);
            }
        }

        return $next($request);
    }
}
