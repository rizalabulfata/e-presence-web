<?php

declare(strict_types=1);

namespace App\Filament\Resources\CardBatches\Pages;

use App\Filament\Resources\CardBatches\CardBatchResource;
use Filament\Resources\Pages\ListRecords;

class ListCardBatches extends ListRecords
{
    protected static string $resource = CardBatchResource::class;
}
