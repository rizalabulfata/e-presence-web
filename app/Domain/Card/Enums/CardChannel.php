<?php

declare(strict_types=1);

namespace App\Domain\Card\Enums;

use Filament\Support\Contracts\HasLabel;

enum CardChannel: string implements HasLabel
{
    case Admin = 'admin';
    case Kiosk = 'kiosk';
    case Import = 'import';
    case Rapid = 'rapid';
    case ParentReport = 'parent_report';
    case System = 'system';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Admin => __('card.channel.admin'),
            self::Kiosk => __('card.channel.kiosk'),
            self::Import => __('card.channel.import'),
            self::Rapid => __('card.channel.rapid'),
            self::ParentReport => __('card.channel.parent_report'),
            self::System => __('card.channel.system'),
        };
    }
}
