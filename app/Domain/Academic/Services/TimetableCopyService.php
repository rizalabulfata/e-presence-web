<?php

namespace App\Domain\Academic\Services;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\TimetableSession;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TimetableCopyService
{
    /**
     * Copy all (or active) timetable sessions from one academic year to another within the same school.
     *
     * @param  array{
     *     only_active?: bool,
     *     create_missing_classes?: bool,
     *     skip_existing?: bool,
     *     use_subject_default_teacher?: bool,
     * }  $options
     * @return array{copied: int, skipped_duplicate: int, skipped_missing_class: int, classes_created: int}
     */
    public function copyAcademicYearSchedule(
        AcademicYear $sourceYear,
        AcademicYear $targetYear,
        array $options = [],
    ): array {
        if ((int) $sourceYear->school_id !== (int) $targetYear->school_id) {
            throw new InvalidArgumentException('Cannot copy timetable across different schools.');
        }

        if ((int) $sourceYear->id === (int) $targetYear->id) {
            throw new InvalidArgumentException('Source and target academic year cannot be the same.');
        }

        $onlyActive = (bool) ($options['only_active'] ?? true);

        $sessions = TimetableSession::withoutSchoolScope()
            ->where('school_id', $sourceYear->school_id)
            ->where('academic_year_id', $sourceYear->id)
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->with(['classGroup', 'subject'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return $this->copySessionsToAcademicYear($sessions, $targetYear, $options);
    }

    /**
     * Copy selected timetable sessions into a target academic year within the same school.
     *
     * @param  iterable<int, TimetableSession>  $sessions
     * @param  array{
     *     create_missing_classes?: bool,
     *     skip_existing?: bool,
     *     use_subject_default_teacher?: bool,
     * }  $options
     * @return array{copied: int, skipped_duplicate: int, skipped_missing_class: int, classes_created: int}
     */
    public function copySessionsToAcademicYear(
        iterable $sessions,
        AcademicYear $targetYear,
        array $options = [],
    ): array {
        $createMissingClasses = (bool) ($options['create_missing_classes'] ?? true);
        $skipExisting = (bool) ($options['skip_existing'] ?? true);
        $useSubjectDefaultTeacher = (bool) ($options['use_subject_default_teacher'] ?? false);

        if ($sessions instanceof EloquentCollection) {
            $sessions->loadMissing(['classGroup', 'subject']);
        }

        return DB::transaction(function () use (
            $sessions,
            $targetYear,
            $createMissingClasses,
            $skipExisting,
            $useSubjectDefaultTeacher,
        ): array {
            $targetClasses = ClassGroup::withoutSchoolScope()
                ->where('school_id', $targetYear->school_id)
                ->where('academic_year_id', $targetYear->id)
                ->get()
                ->keyBy(fn (ClassGroup $classGroup): string => $this->normalizeClassName($classGroup->name));

            $existingSessionKeys = TimetableSession::withoutSchoolScope()
                ->where('school_id', $targetYear->school_id)
                ->where('academic_year_id', $targetYear->id)
                ->get(['class_group_id', 'day_of_week', 'start_time', 'end_time'])
                ->mapWithKeys(fn (TimetableSession $session): array => [
                    $this->buildSessionSlotKey(
                        (int) $session->class_group_id,
                        (int) $session->day_of_week,
                        $session->start_time,
                        $session->end_time,
                    ) => true,
                ])
                ->all();

            $copied = 0;
            $skippedDuplicate = 0;
            $skippedMissingClass = 0;
            $classesCreated = 0;

            foreach ($sessions as $session) {
                if ((int) $session->school_id !== (int) $targetYear->school_id) {
                    continue;
                }

                if ((int) $session->academic_year_id === (int) $targetYear->id) {
                    $skippedDuplicate++;

                    continue;
                }

                $sourceClassGroup = $session->relationLoaded('classGroup')
                    ? $session->classGroup
                    : ClassGroup::withoutSchoolScope()->find($session->class_group_id);

                if (! $sourceClassGroup) {
                    $skippedMissingClass++;

                    continue;
                }

                $normalizedName = $this->normalizeClassName($sourceClassGroup->name);
                $targetClassGroup = $targetClasses->get($normalizedName);

                if (! $targetClassGroup) {
                    if (! $createMissingClasses) {
                        $skippedMissingClass++;

                        continue;
                    }

                    $targetClassGroup = ClassGroup::withoutSchoolScope()->create([
                        'school_id' => $targetYear->school_id,
                        'academic_year_id' => $targetYear->id,
                        'grade_id' => $sourceClassGroup->grade_id,
                        'name' => $sourceClassGroup->name,
                        'homeroom_teacher_id' => $sourceClassGroup->homeroom_teacher_id,
                    ]);

                    $targetClasses->put($normalizedName, $targetClassGroup);
                    $classesCreated++;
                }

                $slotKey = $this->buildSessionSlotKey(
                    (int) $targetClassGroup->id,
                    (int) $session->day_of_week,
                    $session->start_time,
                    $session->end_time,
                );

                if ($skipExisting && isset($existingSessionKeys[$slotKey])) {
                    $skippedDuplicate++;

                    continue;
                }

                $teacherId = $session->teacher_id;
                if (! $teacherId && $useSubjectDefaultTeacher) {
                    $subject = $session->relationLoaded('subject')
                        ? $session->subject
                        : $session->subject()->withoutGlobalScopes()->first();
                    $teacherId = $subject?->default_teacher_id;
                }

                TimetableSession::withoutSchoolScope()->create([
                    'school_id' => $targetYear->school_id,
                    'academic_year_id' => $targetYear->id,
                    'class_group_id' => $targetClassGroup->id,
                    'subject_id' => $session->subject_id,
                    'teacher_id' => $teacherId,
                    'day_of_week' => $session->day_of_week,
                    'start_time' => $this->normalizeTime($session->start_time),
                    'end_time' => $this->normalizeTime($session->end_time),
                    'room' => $session->room,
                    'is_active' => (bool) $session->is_active,
                ]);

                $existingSessionKeys[$slotKey] = true;
                $copied++;
            }

            return [
                'copied' => $copied,
                'skipped_duplicate' => $skippedDuplicate,
                'skipped_missing_class' => $skippedMissingClass,
                'classes_created' => $classesCreated,
            ];
        });
    }

    private function normalizeClassName(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    private function normalizeTime(string $time): string
    {
        return substr(trim($time), 0, 5);
    }

    private function buildSessionSlotKey(int $classGroupId, int $dayOfWeek, string $startTime, string $endTime): string
    {
        return implode('|', [
            $classGroupId,
            $dayOfWeek,
            $this->normalizeTime($startTime),
            $this->normalizeTime($endTime),
        ]);
    }
}
