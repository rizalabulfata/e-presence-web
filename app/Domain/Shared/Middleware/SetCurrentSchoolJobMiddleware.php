<?php

namespace App\Domain\Shared\Middleware;

use App\Domain\Shared\Contracts\CurrentSchool;
use Closure;

class SetCurrentSchoolJobMiddleware
{
    public function handle(object $job, Closure $next): mixed
    {
        if (property_exists($job, 'schoolId') && $job->schoolId !== null) {
            app(CurrentSchool::class)->set($job->schoolId);
        }

        return $next($job);
    }
}
