<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Traits\HasShieldFormComponents;
use BezhanSalleh\PluginEssentials\Concerns\Resource as Essentials;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Override;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    use Essentials\BelongsToParent;
    use Essentials\BelongsToTenant;
    use Essentials\HasGlobalSearch;
    use Essentials\HasLabels;
    use Essentials\HasNavigation;
    use HasShieldFormComponents;

    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('filament-shield::filament-shield.field.name'))
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('school_id', app(CurrentSchool::class)->get())
                                    )
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('order')
                                    ->label(__('role.fields.order'))
                                    ->helperText('Semakin kecil nilainya, semakin tinggi tingkat wewenang (1 = Super Admin, 2 = School Admin).')
                                    ->numeric()
                                    ->minValue(fn (): int => auth()->user()?->isSuperAdmin() ? 1 : max(2, (int) auth()->user()?->getHighestRoleOrder()))
                                    ->default(fn (): int => (int) (Role::max('order') ?? 0) + 1)
                                    ->required(),

                                TextInput::make('guard_name')
                                    ->label(__('filament-shield::filament-shield.field.guard_name'))
                                    ->default(Utils::getFilamentAuthGuard())
                                    ->nullable()
                                    ->maxLength(255),

                                Select::make(config('permission.column_names.team_foreign_key'))
                                    ->label(__('filament-shield::filament-shield.field.team'))
                                    ->placeholder(__('filament-shield::filament-shield.field.team.placeholder'))
                                    /** @phpstan-ignore-next-line */
                                    ->default(Filament::getTenant()?->id)
                                    ->options(fn (): array => in_array(Utils::getTenantModel(), [null, '', '0'], true) ? [] : Utils::getTenantModel()::pluck('name', 'id')->toArray())
                                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled())
                                    ->dehydrated(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                                static::getSelectAllFormComponent(),

                            ])
                            ->columns([
                                'sm' => 2,
                                'lg' => 3,
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                static::getShieldFormComponents(),
            ]);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('order', 'asc')
            ->reorderable('order')
            ->authorizeReorder(fn (): bool => auth()->user()?->isSuperAdmin() || (bool) auth()->user()?->can('reorder_role'))
            ->columns([
                TextColumn::make('order')
                    ->label(__('role.fields.order'))
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('name')
                    ->weight(FontWeight::Medium)
                    ->label(__('filament-shield::filament-shield.column.name'))
                    ->formatStateUsing(fn (string $state): string => Lang::has('role.roles.'.$state) ? __('role.roles.'.$state) : Str::headline($state))
                    ->description(fn ($record) => ! empty($record->description) ? (Lang::has('role.descriptions.'.$record->name) ? __('role.descriptions.'.$record->name) : $record->description) : null)
                    ->searchable(),
                TextColumn::make('guard_name')
                    ->badge()
                    ->color('warning')
                    ->label(__('filament-shield::filament-shield.column.guard_name')),
                TextColumn::make('team.name')
                    ->default('Global')
                    ->badge()
                    ->color(fn (mixed $state): string => str($state)->contains('Global') ? 'gray' : 'primary')
                    ->label(__('filament-shield::filament-shield.column.team'))
                    ->searchable()
                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                TextColumn::make('permissions_count')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.permissions'))
                    ->counts('permissions')
                    ->color('primary'),
                TextColumn::make('updated_at')
                    ->label(__('filament-shield::filament-shield.column.updated_at'))
                    ->dateTime(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label(__('role.actions.view_matrix'))
                    ->icon('heroicon-o-eye'),
                EditAction::make()
                    ->hidden(fn ($record) => ($record->school_id === null && ! auth()->user()?->isSuperAdmin()) || (! auth()->user()?->isSuperAdmin() && (int) $record->order < (int) auth()->user()?->getHighestRoleOrder())),
                DeleteAction::make()
                    ->hidden(fn ($record) => (bool) $record->is_system || $record->school_id === null || (! auth()->user()?->isSuperAdmin() && (int) $record->order <= (int) auth()->user()?->getHighestRoleOrder())),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getModel(): string
    {
        return Utils::getRoleModel();
    }

    public static function getEloquentQuery(): Builder
    {
        $schoolId = app(CurrentSchool::class)->get();
        $user = auth()->user();

        $query = parent::getEloquentQuery();

        if ($user?->isSuperAdmin()) {
            return $query->where(function ($q) use ($schoolId) {
                if ($schoolId !== null) {
                    $q->where('school_id', $schoolId);
                }
                $q->orWhereNull('school_id');
            });
        }

        if ($schoolId !== null) {
            return $query->where('school_id', $schoolId);
        }

        return $query;
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return Utils::getResourceSlug();
    }

    public static function getCluster(): ?string
    {
        return Utils::getResourceCluster();
    }

    public static function getEssentialsPlugin(): ?FilamentShieldPlugin
    {
        return FilamentShieldPlugin::get();
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.role');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.roles');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.roles');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.access_control');
    }
}
