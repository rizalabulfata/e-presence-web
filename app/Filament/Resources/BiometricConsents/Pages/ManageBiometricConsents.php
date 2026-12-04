<?php

namespace App\Filament\Resources\BiometricConsents\Pages;

use App\Filament\Resources\BiometricConsents\BiometricConsentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBiometricConsents extends ManageRecords
{
    protected static string $resource = BiometricConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('roster.biometrics.add_manual')),
        ];
    }
}
