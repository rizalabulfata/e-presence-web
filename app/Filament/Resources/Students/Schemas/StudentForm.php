<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('roster.students.section_identity'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('identifier_number')
                                ->label(__('roster.students.id_label'))
                                ->placeholder(__('roster.students.id_placeholder'))
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: Person::class,
                                    column: 'identifier_number',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', app(CurrentSchool::class)->get())->whereNull('deleted_at')
                                )
                                ->validationMessages([
                                    'unique' => __('roster.students.unique_id'),
                                ]),

                            TextInput::make('name')
                                ->label(__('roster.students.name'))
                                ->placeholder(__('roster.students.name_placeholder'))
                                ->required()
                                ->maxLength(255),

                            TextInput::make('nickname')
                                ->label(__('roster.students.nickname'))
                                ->placeholder(__('roster.students.nickname_placeholder'))
                                ->maxLength(50)
                                ->helperText(__('roster.students.nickname_help')),

                            Select::make('gender')
                                ->label(__('roster.students.gender'))
                                ->options(fn (): array => __('roster.gender'))
                                ->required(),

                            Select::make('class_group_id')
                                ->label(__('roster.students.class_group'))
                                ->options(fn () => ClassGroup::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required(),

                            Select::make('status')
                                ->label(__('roster.students.status'))
                                ->options(fn (): array => __('roster.status'))
                                ->default('active')
                                ->required(),

                            FileUpload::make('photo_path')
                                ->label(__('roster.students.photo'))
                                ->image()
                                ->directory('students/photos')
                                ->maxSize(2048)
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make(__('roster.students.section_contact'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('phone')
                                ->label(__('roster.students.phone'))
                                ->tel()
                                ->maxLength(30),

                            TextInput::make('email')
                                ->label(__('roster.students.email'))
                                ->email()
                                ->maxLength(255),
                        ]),
                    ]),
            ]);
    }
}
