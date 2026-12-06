<?php

declare(strict_types=1);

namespace App\Filament\Resources\MobileAppReleases\Pages;

use App\Filament\Resources\MobileAppReleases\MobileAppReleaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMobileAppReleases extends ManageRecords
{
    protected static string $resource = MobileAppReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $data['created_by_user_id'] = auth()->id();

                    return $data;
                }),
        ];
    }
}
