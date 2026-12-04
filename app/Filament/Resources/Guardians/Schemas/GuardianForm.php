<?php

namespace App\Filament\Resources\Guardians\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GuardianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('roster.guardians.section_identity'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('roster.guardians.name'))
                                ->required()
                                ->maxLength(255),

                            Select::make('relationship')
                                ->label(__('roster.guardians.relationship'))
                                ->options(fn (): array => __('roster.guardian_relationship'))
                                ->required(),

                            Select::make('address_preference')
                                ->label(__('roster.guardians.address_preference'))
                                ->options([
                                    'Ayah' => 'Ayah',
                                    'Bunda' => 'Bunda',
                                    'Bapak' => 'Bapak',
                                    'Ibu' => 'Ibu',
                                    'Ayah/Bunda' => 'Ayah/Bunda',
                                ])
                                ->placeholder(__('roster.guardians.address_pref_placeholder'))
                                ->helperText(__('roster.guardians.address_pref_help')),

                            TextInput::make('phone')
                                ->label(__('roster.guardians.phone'))
                                ->tel()
                                ->required()
                                ->maxLength(30)
                                ->helperText(__('roster.guardians.phone_help')),

                            TextInput::make('email')
                                ->label(__('roster.guardians.email'))
                                ->email()
                                ->maxLength(255),

                            Textarea::make('address')
                                ->label(__('roster.guardians.address'))
                                ->rows(3)
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }
}
