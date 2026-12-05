<?php

declare(strict_types=1);

namespace App\Filament\Pages;

class LoginAppearance extends IndexLoginAppearance
{
    protected static ?string $slug = 'login-appearance';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
