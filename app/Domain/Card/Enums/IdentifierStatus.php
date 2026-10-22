<?php

declare(strict_types=1);

namespace App\Domain\Card\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum IdentifierStatus: string implements HasColor, HasLabel
{
    case Unassigned = 'unassigned';
    case Active = 'active';
    case Suspended = 'suspended';
    case Blocked = 'blocked';
    case Replaced = 'replaced';
    case Retired = 'retired';

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string|array|null
    {
        return $this->color();
    }

    public function label(): string
    {
        return match ($this) {
            self::Unassigned => __('card.status.unassigned'),
            self::Active => __('card.status.active'),
            self::Suspended => __('card.status.suspended'),
            self::Blocked => __('card.status.blocked'),
            self::Replaced => __('card.status.replaced'),
            self::Retired => __('card.status.retired'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Unassigned => 'gray',
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Blocked => 'danger',
            self::Replaced => 'secondary',
            self::Retired => 'info',
        };
    }

    public function isUsable(): bool
    {
        return $this === self::Active;
    }
}
