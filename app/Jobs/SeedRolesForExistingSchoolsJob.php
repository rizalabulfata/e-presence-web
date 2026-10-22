<?php

namespace App\Jobs;

use Database\Seeders\RoleCatalogueSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SeedRolesForExistingSchoolsJob implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        (new RoleCatalogueSeeder)->run();
    }
}
