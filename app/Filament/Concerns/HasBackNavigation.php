<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

trait HasBackNavigation
{
    /**
     * Get header action buttons for "Kembali" (back) and "Kembali ke Daftar" (back to list).
     *
     * @return array<Action>
     */
    protected function getBackNavigationHeaderActions(): array
    {
        $indexUrl = method_exists($this, 'getResource') && $this->getResource()
            ? $this->getResource()::getUrl('index')
            : null;

        $backAction = Action::make('back')
            ->label('Kembali')
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->alpineClickHandler($indexUrl
                ? 'document.referrer ? window.history.back() : (window.location.href = '.Js::from($indexUrl).')'
                : 'window.history.back()'
            );

        if (! $indexUrl) {
            return [$backAction];
        }

        $backToListAction = Action::make('back_to_list')
            ->label('Kembali ke Daftar')
            ->icon(Heroicon::OutlinedListBullet)
            ->color('gray')
            ->url($indexUrl);

        return [$backAction, $backToListAction];
    }
}
