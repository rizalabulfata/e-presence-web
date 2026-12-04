<?php

namespace App\Filament\Resources\ClassGroups\Schemas;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class ClassGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                Section::make(__('academic.classes.section_info'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('academic.classes.name'))
                                ->placeholder(__('academic.classes.name_placeholder'))
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: ClassGroup::class,
                                    column: 'name',
                                    ignoreRecord: true,
                                    modifyRuleUsing: function (Unique $rule, callable $get) {
                                        return $rule->where('academic_year_id', $get('academic_year_id'))->whereNull('deleted_at');
                                    }
                                )
                                ->validationMessages([
                                    'unique' => __('academic.classes.unique_name'),
                                ]),

                            Select::make('grade_id')
                                ->label(__('academic.classes.grade'))
                                ->options(fn () => Grade::query()->orderBy('level')->pluck('name', 'id'))
                                ->required()
                                ->searchable(),

                            Select::make('academic_year_id')
                                ->label(__('academic.classes.academic_year'))
                                ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                                ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                                ->required()
                                ->searchable()
                                ->live(),

                            Select::make('homeroom_teacher_id')
                                ->label(__('academic.classes.homeroom_teacher'))
                                ->options(function (callable $get, ?ClassGroup $record) {
                                    $academicYearId = $get('academic_year_id') ?? $record?->academic_year_id;

                                    // Get teachers assigned to other classes in the same academic year
                                    $assignedTeacherIds = ClassGroup::query()
                                        ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
                                        ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                        ->whereNotNull('homeroom_teacher_id')
                                        ->pluck('homeroom_teacher_id')
                                        ->toArray();

                                    return Person::query()
                                        ->whereIn('type', ['teacher', 'staff'])
                                        ->where('status', 'active')
                                        ->whereNotIn('id', $assignedTeacherIds)
                                        ->orderBy('name')
                                        ->pluck('name', 'id');
                                })
                                ->searchable()
                                ->nullable()
                                ->helperText(__('academic.classes.homeroom_help'))
                                ->rules([
                                    fn (callable $get, ?ClassGroup $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                                        if (! $value) {
                                            return;
                                        }

                                        $academicYearId = $get('academic_year_id') ?? $record?->academic_year_id;
                                        if (! $academicYearId) {
                                            return;
                                        }

                                        $alreadyAssigned = ClassGroup::query()
                                            ->where('academic_year_id', $academicYearId)
                                            ->where('homeroom_teacher_id', $value)
                                            ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                            ->first();

                                        if ($alreadyAssigned) {
                                            $teacherName = Person::find($value)?->name ?? __('academic.classes.default_teacher_label');
                                            $fail(__('academic.classes.homeroom_taken', [
                                                'teacher' => $teacherName,
                                                'class' => $alreadyAssigned->name,
                                            ]));
                                        }
                                    },
                                ]),
                        ]),
                    ]),
            ]);
    }
}
