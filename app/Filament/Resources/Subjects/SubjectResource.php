<?php

namespace App\Filament\Resources\Subjects;

use App\Domain\Academic\Models\Subject;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('admin.resources.subject');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.subjects');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.subjects');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.academic');
    }

    public static function form(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('academic.subjects.code'))
                    ->placeholder(__('academic.subjects.code_placeholder'))
                    ->required()
                    ->maxLength(50)
                    ->unique(
                        table: Subject::class,
                        column: 'code',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', $schoolId)->whereNull('deleted_at')
                    )
                    ->validationMessages([
                        'unique' => __('academic.subjects.unique_code'),
                    ]),
                TextInput::make('unique_code')
                    ->label(__('academic.subjects.scan_code'))
                    ->placeholder(__('academic.subjects.scan_code_placeholder'))
                    ->helperText(__('academic.subjects.scan_code_help'))
                    ->maxLength(30)
                    ->unique(
                        table: Subject::class,
                        column: 'unique_code',
                        ignoreRecord: true,
                    )
                    ->validationMessages([
                        'unique' => __('academic.subjects.unique_scan_code'),
                    ]),
                TextInput::make('name')
                    ->label(__('academic.subjects.name'))
                    ->placeholder(__('academic.subjects.name_placeholder'))
                    ->required()
                    ->maxLength(150),
                Select::make('default_teacher_id')
                    ->label(__('academic.subjects.default_teacher'))
                    ->placeholder(__('academic.subjects.default_teacher_placeholder'))
                    ->helperText(__('academic.subjects.default_teacher_help'))
                    ->options(fn () => Person::query()
                        ->whereIn('type', ['teacher', 'staff'])
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->nullable()
                    ->searchable()
                    ->preload(),
                Toggle::make('is_active')
                    ->label(__('academic.subjects.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.subjects.col_code'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('unique_code')
                    ->label(__('academic.subjects.col_scan_code'))
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->copyMessage(__('academic.subjects.copied'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.subjects.col_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('defaultTeacher.name')
                    ->label(__('academic.subjects.col_default_teacher'))
                    ->placeholder('—')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('academic.subjects.col_status'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('academic.subjects.col_created'))
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('open_scan')
                    ->label(__('academic.subjects.open_scan'))
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (Subject $record): string => url("/scan/{$record->unique_code}"))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSubjects::route('/'),
        ];
    }
}
