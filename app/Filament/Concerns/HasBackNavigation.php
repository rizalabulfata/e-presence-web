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
            ->label(__('admin.actions.back'))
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
            ->label(__('admin.actions.back_to_list'))
            ->icon(Heroicon::OutlinedListBullet)
            ->color('gray')
            ->url($indexUrl);

        return [$backAction, $backToListAction];
    }
}
