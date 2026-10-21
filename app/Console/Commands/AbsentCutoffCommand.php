<?php

namespace App\Console\Commands;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AbsentCutoffCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:absent-cutoff 
                            {--school= : School ID to process}
                            {--date= : Specific date to evaluate (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate cutoff attendance and record absent/leave statuses for students without scan records';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $schoolId = $this->option('school');
        $dateOption = $this->option('date');

        $schools = School::query()
            ->where('is_active', true)
            ->when($schoolId, fn ($q) => $q->where('id', $schoolId))
            ->get();

        $totalMarked = 0;

        foreach ($schools as $school) {
            $tz = $school->timezone ?: 'Asia/Jakarta';
            $today = $dateOption
                ? CarbonImmutable::parse($dateOption, $tz)
                : CarbonImmutable::now($tz);

            $dateStr = $today->toDateString();

            // 1. Check if calendar day marks holiday or non-school day
            $calendarDay = CalendarDay::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereDate('date', $dateStr)
                ->first();

            if ($calendarDay && (! $calendarDay->is_school_day || $calendarDay->type === 'holiday')) {
                $this->info("School [{$school->name}]: Skipping {$dateStr} (marked non-school day/holiday).");

                continue;
            }

            // Skip weekends if no custom school day override
            if ($today->isWeekend() && (! $calendarDay || ! $calendarDay->is_school_day)) {
                $this->info("School [{$school->name}]: Skipping {$dateStr} (weekend).");

                continue;
            }

            // Resolve active academic year
            $academicYear = AcademicYear::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->first();

            // 2. Fetch all active students
            $students = Person::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('type', 'student')
                ->where('status', 'active')
                ->get();

            $schoolMarked = 0;

            foreach ($students as $student) {
                // Check if an attendance record already exists for today
                $alreadyRecorded = AttendanceDay::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('person_id', $student->id)
                    ->whereDate('date', $dateStr)
                    ->exists();

                if ($alreadyRecorded) {
                    continue;
                }

                // Check for approved leave request
                $approvedLeave = LeaveRequest::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('person_id', $student->id)
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $dateStr)
                    ->whereDate('end_date', '>=', $dateStr)
                    ->first();

                if ($approvedLeave) {
                    $status = $approvedLeave->type === 'sick' ? 'sick' : 'excused';
                    $notes = "Approved leave request #{$approvedLeave->id} ({$approvedLeave->type})";
                } else {
                    $status = 'absent';
                    $notes = 'Marked absent past cut-off';
                }

                AttendanceDay::create([
                    'school_id' => $school->id,
                    'person_id' => $student->id,
                    'academic_year_id' => $academicYear?->id,
                    'date' => $dateStr,
                    'status' => $status,
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'is_manual_override' => false,
                    'notes' => $notes,
                ]);

                $schoolMarked++;
            }

            $totalMarked += $schoolMarked;
            $this->info("School [{$school->name}]: Processed {$students->count()} students. Marked {$schoolMarked} records for {$dateStr}.");
        }

        $this->info("Absent cutoff completed. Total records created: {$totalMarked}.");

        return self::SUCCESS;
    }
}
