<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use Illuminate\Database\Seeder;

class LoginAppearanceSeeder extends Seeder
{
    /**
     * Seed the default login appearance setting.
     */
    public function run(): void
    {
        LoginAppearanceSetting::firstOrCreate(
            ['id' => 1],
            [
                'theme' => LoginTheme::Classic,
                'options' => [],
            ]
        );
    }
}
