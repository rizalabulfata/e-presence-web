<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Domain\LoginAppearance\DTO\LoginThemeOptions;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    public bool $isPreview = false;

    protected bool $hasTopbar = false;

    public function hasTopbar(): bool
    {
        return false;
    }

    public function boot(): void
    {
        // Early preview detection before schemas or form components are initialized
        if (request()->hasValidSignature() && (request()->filled('preview_token') || request()->boolean('lp_preview'))) {
            $this->isPreview = true;
            if (request()->filled('preview_token')) {
                app(LoginAppearanceResolver::class)->applyPreviewToken(request()->query('preview_token'));
            }
        }
    }

    public function mount(): void
    {
        /** @var LoginAppearanceResolver $resolver */
        $resolver = app(LoginAppearanceResolver::class);

        // Check for signed preview request
        if (request()->hasValidSignature() && (request()->filled('preview_token') || request()->boolean('lp_preview'))) {
            $this->isPreview = true;
            if (request()->filled('preview_token')) {
                $resolver->applyPreviewToken(request()->query('preview_token'));
            }

            // In preview mode, do NOT redirect authenticated admins away to the dashboard
            $this->form->fill();

            return;
        }

        parent::mount();
    }

    public function authenticate(): ?LoginResponse
    {
        if ($this->isPreview) {
            return null;
        }

        return parent::authenticate();
    }

    public function render(): ViewContract
    {
        if ($this->isPreview) {
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Robots-Tag: noindex, nofollow');
        }

        return parent::render();
    }

    protected function getPasswordFormComponent(): Component
    {
        $options = $this->getAppearanceOptions();

        $input = TextInput::make('password')
            ->label(__('filament-panels::auth/pages/login.form.password.label'))
            ->password()
            ->autocomplete('current-password')
            ->required();

        if ($options->show_password_toggle) {
            $input->revealable();
        }

        if ($options->show_forgot_password) {
            $resetUrl = filament()->hasPasswordReset() ? filament()->getRequestPasswordResetUrl() : '#';
            $input->hint(new HtmlString(Blade::render(
                '<x-filament::link :href="$resetUrl" tabindex="-1">'.__('filament-panels::auth/pages/login.actions.request_password_reset.label').'</x-filament::link>',
                ['resetUrl' => $resetUrl]
            )));
        } else {
            $input->hint(null);
        }

        return $input;
    }

    protected function getRememberFormComponent(): Component
    {
        $options = $this->getAppearanceOptions();

        return Checkbox::make('remember')
            ->label(__('filament-panels::auth/pages/login.form.remember.label'))
            ->visible((bool) $options->show_remember_me);
    }

    public function getHeading(): string|Htmlable
    {
        $options = $this->getAppearanceOptions();

        if (! empty($options->title)) {
            return $options->title;
        }

        return parent::getHeading();
    }

    public function getSubheading(): string|Htmlable|null
    {
        $options = $this->getAppearanceOptions();

        if (! empty($options->tagline)) {
            return $options->tagline;
        }

        return parent::getSubheading();
    }

    protected function getAppearanceOptions(): LoginThemeOptions
    {
        return app(LoginAppearanceResolver::class)->options();
    }
}
