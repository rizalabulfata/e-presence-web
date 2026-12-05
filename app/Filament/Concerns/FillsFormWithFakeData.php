<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Schemas\Schema;

trait FillsFormWithFakeData
{
    /**
     * Populate the form with fake data after initial fill when enabled.
     */
    protected function afterFill(): void
    {
        if (! $this->shouldFillFormWithFakeData()) {
            return;
        }

        $form = $this->getSchema('form');

        if ($form instanceof Schema && Schema::hasMacro('fake')) {
            $fake = [$form, 'fake'];

            if (is_callable($fake)) {
                $fake();
            }
        }
    }

    /**
     * Determine whether the form should be pre-filled with fake data.
     */
    protected function shouldFillFormWithFakeData(): bool
    {
        return app()->environment('local');
    }
}
