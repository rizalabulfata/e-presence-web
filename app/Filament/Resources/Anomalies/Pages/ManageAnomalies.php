<?php

namespace App\Filament\Resources\Anomalies\Pages;

use App\Filament\Resources\Anomalies\AnomalyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAnomalies extends ManageRecords
{
    protected static string $resource = AnomalyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
