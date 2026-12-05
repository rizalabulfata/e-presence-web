<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Semester;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceAdjustment;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\CardBatch;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Communication\Models\AnnouncementRead;
use App\Domain\Device\Models\Device;
use App\Domain\Notification\Models\NotificationLog;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RealDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $passwordHash = Hash::make('password123');

        // 1. Primary School & Secondary School (Multi-School Coverage)
        $school = School::firstOrCreate(
            ['code' => 'SMPN1SBY'],
            [
                'name' => 'SMP Negeri 1 Surabaya',
                'timezone' => 'Asia/Jakarta',
                'locale' => 'id',
                'rfid_pepper' => 'schoolabsen-rfid-pepper-demo',
                'settings' => [
                    'checkin_start' => '06:00',
                    'checkin_cutoff' => '07:00',
                    'checkin_end' => '08:00',
                    'checkout_start' => '14:00',
                    'checkout_end' => '17:00',
                    'debounce_minutes' => 5,
                    'late_grace_period_minutes' => 5,
                    'clock_drift_threshold_seconds' => 120,
                    'reader_profile' => 'standard_hex',
                    'scanner_theme' => 'playful',
                    'classroom_scanner_theme' => 'playful',
                    'tone' => 'warm',
                    'arrival_emojis_enabled' => true,
                    'notify_guardian_card_status' => true,
                ],
                'is_active' => true,
            ]
        );

        $school2 = School::firstOrCreate(
            ['code' => 'SMPN2SBY'],
            [
                'name' => 'SMP Negeri 2 Surabaya',
                'timezone' => 'Asia/Jakarta',
                'locale' => 'id',
                'rfid_pepper' => 'schoolabsen-rfid-pepper-smpn2',
                'settings' => [
                    'checkin_start' => '06:00',
                    'checkin_cutoff' => '07:00',
                    'checkin_end' => '08:00',
                    'checkout_start' => '14:00',
                    'checkout_end' => '17:00',
                    'debounce_minutes' => 5,
                    'late_grace_period_minutes' => 5,
                    'clock_drift_threshold_seconds' => 120,
                    'reader_profile' => 'standard_hex',
                ],
                'is_active' => true,
            ]
        );

        // 2. Seed Roles, Permissions & Login Appearance
        app(CurrentSchool::class)->set($school->id);
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(LoginAppearanceSeeder::class);
        (new RoleCatalogueSeeder)->seedSchoolRoles($school2->id);

        app(CurrentSchool::class)->set($school->id);
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school->id);
        }

        $adminUser = User::where('email', 'admin@school.sch.id')->firstOrFail();
        $tuUser = User::where('email', 'tu@school.sch.id')->firstOrFail();

        // 3. Academic Years & Semesters
        $prevYear = AcademicYear::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025/2026'],
            [
                'start_date' => '2025-07-14',
                'end_date' => '2026-06-20',
                'is_active' => false,
            ]
        );
        Semester::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $prevYear->id, 'order' => 1],
            ['name' => 'Semester Ganjil', 'start_date' => '2025-07-14', 'end_date' => '2025-12-20', 'is_active' => false]
        );
        Semester::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $prevYear->id, 'order' => 2],
            ['name' => 'Semester Genap', 'start_date' => '2026-01-05', 'end_date' => '2026-06-20', 'is_active' => false]
        );

        $activeYear = AcademicYear::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027'],
            [
                'start_date' => '2026-07-15',
                'end_date' => '2027-06-20',
                'is_active' => true,
            ]
        );
        Semester::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $activeYear->id, 'order' => 1],
            ['name' => 'Semester Ganjil', 'start_date' => '2026-07-15', 'end_date' => '2026-12-20', 'is_active' => true]
        );
        Semester::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $activeYear->id, 'order' => 2],
            ['name' => 'Semester Genap', 'start_date' => '2027-01-04', 'end_date' => '2027-06-20', 'is_active' => false]
        );

        // 4. Grades (7, 8, 9)
        $grades = collect([
            7 => Grade::firstOrCreate(['school_id' => $school->id, 'level' => 7], ['name' => 'Kelas 7']),
            8 => Grade::firstOrCreate(['school_id' => $school->id, 'level' => 8], ['name' => 'Kelas 8']),
            9 => Grade::firstOrCreate(['school_id' => $school->id, 'level' => 9], ['name' => 'Kelas 9']),
        ]);

        // 5. Teachers (15) & Staff (5) with Name-Based RFID Cards
        $teachers = $this->seedTeachers($school, $passwordHash, $adminUser);
        $staffMembers = $this->seedStaff($school, $passwordHash, $adminUser);

        // 6. Normal Classes for Grades 7, 8, and 9 (7-A..7-C, 8-A..8-C, 9-A..9-C)
        $classSpecs = [
            ['grade' => 7, 'name' => '7-A', 'teacher_index' => 0],
            ['grade' => 7, 'name' => '7-B', 'teacher_index' => 1],
            ['grade' => 7, 'name' => '7-C', 'teacher_index' => 2],
            ['grade' => 8, 'name' => '8-A', 'teacher_index' => 3],
            ['grade' => 8, 'name' => '8-B', 'teacher_index' => 4],
            ['grade' => 8, 'name' => '8-C', 'teacher_index' => 5],
            ['grade' => 9, 'name' => '9-A', 'teacher_index' => 6],
            ['grade' => 9, 'name' => '9-B', 'teacher_index' => 7],
            ['grade' => 9, 'name' => '9-C', 'teacher_index' => 8],
        ];

        $classGroups = collect();
        foreach ($classSpecs as $spec) {
            $homeroomTeacher = $teachers->get($spec['teacher_index']);
            $classGroup = ClassGroup::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'academic_year_id' => $activeYear->id,
                    'name' => $spec['name'],
                ],
                [
                    'grade_id' => $grades->get($spec['grade'])->id,
                    'homeroom_teacher_id' => $homeroomTeacher?->id,
                ]
            );
            if ($classGroup->homeroom_teacher_id === null && $homeroomTeacher) {
                $classGroup->update(['homeroom_teacher_id' => $homeroomTeacher->id]);
            }
            $classGroups->push($classGroup);
        }

        // 7. 15 Mata Pelajaran (Subjects) & Timetable Sessions
        $subjects = $this->seedSubjects($school, $teachers);
        $sessions = $this->seedTimetableSessions($school, $activeYear, $classGroups, $subjects, $teachers);

        // 8. Card Batches & Unassigned Blank Stock
        $batches = $this->seedCardBatchesAndStock($school, $adminUser);

        // 9. 100 Students + 100 Unique Guardians + Name-Based RFID Cards + Biometrics + Card Reports
        [$students, $guardians] = $this->seedStudentsAndGuardians(
            $school,
            $classGroups,
            $batches,
            $adminUser,
            $tuUser,
            $passwordHash
        );

        // 10. Devices, Schedules & Calendar Days
        $devices = $this->seedDevices($school);
        $schedules = $this->seedSchedules($school, $grades);
        $this->seedCalendarDays($school, $activeYear, $schedules);

        // 11. Attendance Days, Gate Events, Adjustments, Session Attendances, Leaves, Anomalies
        $this->seedAttendanceAndOperations(
            $school,
            $activeYear,
            $students,
            $guardians,
            $teachers,
            $staffMembers,
            $devices,
            $sessions,
            $adminUser,
            $tuUser
        );

        // 12. Announcements, Reads, Push Tokens, Notifications, Sync Changes & Audit Logs
        $this->seedCommunicationsAndLogs($school, $grades, $classGroups, $guardians, $adminUser, $students);

        // 13. Secondary School Sample Data (Multi-School Monitoring & Switcher)
        $this->seedSecondarySchool($school2, $passwordHash);

        // Reset active context back to primary school
        app(CurrentSchool::class)->set($school->id);
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school->id);
        }
    }

    /**
     * @return Collection<int, Person>
     */
    private function seedTeachers(School $school, string $passwordHash, User $actor): Collection
    {
        $teacherSpecs = [
            ['nip' => 'NIP-198001012005012001', 'name' => 'Dra. Endang Purwanti, M.Pd', 'nickname' => 'Bu Endang', 'gender' => 'female', 'email' => 'guru@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198203152006041002', 'name' => 'Drs. Bambang Wijaya', 'nickname' => 'Pak Bambang', 'gender' => 'male', 'email' => 'guru2@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198506202009022003', 'name' => 'Siti Nurhaliza, S.Pd', 'nickname' => 'Bu Siti', 'gender' => 'female', 'email' => 'guru3@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-197911082005011004', 'name' => 'Ahmad Fauzi, M.Si', 'nickname' => 'Pak Fauzi', 'gender' => 'male', 'email' => 'guru4@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198804122011012005', 'name' => 'Rina Kusuma Dewi, S.Pd', 'nickname' => 'Bu Rina', 'gender' => 'female', 'email' => 'guru5@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198309252008011006', 'name' => 'Agus Salim, S.Ag', 'nickname' => 'Pak Agus', 'gender' => 'male', 'email' => 'guru6@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198702172010012007', 'name' => 'Dewi Kartika Sari, M.Pd', 'nickname' => 'Bu Dewi', 'gender' => 'female', 'email' => 'guru7@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198407302009031008', 'name' => 'Hadi Pranoto, S.Or', 'nickname' => 'Pak Hadi', 'gender' => 'male', 'email' => 'guru8@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-199001142014022009', 'name' => 'Nurul Hidayah, S.Kom', 'nickname' => 'Bu Nurul', 'gender' => 'female', 'email' => 'guru9@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198605092011011010', 'name' => 'Eko Prasetyo, S.Sn', 'nickname' => 'Pak Eko', 'gender' => 'male', 'email' => 'guru10@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-199108222015022011', 'name' => 'Maya Puspita, S.Pd', 'nickname' => 'Bu Maya', 'gender' => 'female', 'email' => 'guru11@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198912032014021012', 'name' => 'Dedi Kurniawan, S.Pd', 'nickname' => 'Pak Dedi', 'gender' => 'male', 'email' => 'guru12@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-199204182018012013', 'name' => 'Fitriani Rahma, S.Psi', 'nickname' => 'Bu Fitri', 'gender' => 'female', 'email' => 'guru13@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-198110112006041014', 'name' => 'Wahyu Nugroho, M.Pd', 'nickname' => 'Pak Wahyu', 'gender' => 'male', 'email' => 'guru14@school.sch.id', 'status' => 'active'],
            ['nip' => 'NIP-197503012000031015', 'name' => 'Purnomo Hadi, S.Pd', 'nickname' => 'Pak Purnomo', 'gender' => 'male', 'email' => 'guru15@school.sch.id', 'status' => 'inactive'],
        ];

        $teachers = collect();
        foreach ($teacherSpecs as $index => $spec) {
            $phone = '08124000'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'school_id' => $school->id,
                    'name' => $spec['name'],
                    'password' => $passwordHash,
                    'role' => RoleEnum::HomeroomTeacher->value,
                    'phone' => $phone,
                    'locale' => 'id',
                    'is_active' => $spec['status'] === 'active',
                ]
            );
            if (! $user->hasRole(RoleEnum::HomeroomTeacher->value)) {
                $user->assignRole(RoleEnum::HomeroomTeacher->value);
            }

            $person = Person::firstOrCreate(
                ['school_id' => $school->id, 'identifier_number' => $spec['nip']],
                [
                    'user_id' => $user->id,
                    'type' => 'teacher',
                    'name' => $spec['name'],
                    'nickname' => $spec['nickname'],
                    'gender' => $spec['gender'],
                    'email' => $spec['email'],
                    'phone' => $phone,
                    'status' => $spec['status'],
                ]
            );
            if ($person->user_id !== $user->id) {
                $person->update(['user_id' => $user->id]);
            }

            $this->ensureNameRfidCard(
                school: $school,
                person: $person,
                cardNumber: 'RFID-TCH-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                status: $spec['status'] === 'active' ? IdentifierStatus::Active : IdentifierStatus::Retired,
                channel: CardChannel::Admin,
                actor: $actor,
                reason: $spec['status'] === 'active' ? null : 'Guru purna tugas / nonaktif'
            );

            $teachers->push($person);
        }

        return $teachers;
    }

    /**
     * @return Collection<int, Person>
     */
    private function seedStaff(School $school, string $passwordHash, User $actor): Collection
    {
        $staffSpecs = [
            ['nip' => 'PEG-202001001', 'name' => 'Hendra Setiawan, A.Md', 'nickname' => 'Pak Hendra', 'gender' => 'male', 'email' => 'staf@school.sch.id', 'status' => 'active'],
            ['nip' => 'PEG-202101002', 'name' => 'Rizky Pratama Putra', 'nickname' => 'Mas Rizky', 'gender' => 'male', 'email' => 'staf2@school.sch.id', 'status' => 'active'],
            ['nip' => 'PEG-202201003', 'name' => 'Lestari Wulandari', 'nickname' => 'Mbak Tari', 'gender' => 'female', 'email' => 'staf3@school.sch.id', 'status' => 'active'],
            ['nip' => 'PEG-202301004', 'name' => 'Surya Darmawan', 'nickname' => 'Pak Surya', 'gender' => 'male', 'email' => 'staf4@school.sch.id', 'status' => 'active'],
            ['nip' => 'PEG-201901005', 'name' => 'Yanti Anggraini', 'nickname' => 'Bu Yanti', 'gender' => 'female', 'email' => 'staf5@school.sch.id', 'status' => 'inactive'],
        ];

        $staff = collect();
        foreach ($staffSpecs as $index => $spec) {
            $phone = '08125000'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'school_id' => $school->id,
                    'name' => $spec['name'],
                    'password' => $passwordHash,
                    'role' => RoleEnum::Staff->value,
                    'phone' => $phone,
                    'locale' => 'id',
                    'is_active' => $spec['status'] === 'active',
                ]
            );
            if (! $user->hasRole(RoleEnum::Staff->value)) {
                $user->assignRole(RoleEnum::Staff->value);
            }

            $person = Person::firstOrCreate(
                ['school_id' => $school->id, 'identifier_number' => $spec['nip']],
                [
                    'user_id' => $user->id,
                    'type' => 'staff',
                    'name' => $spec['name'],
                    'nickname' => $spec['nickname'],
                    'gender' => $spec['gender'],
                    'email' => $spec['email'],
                    'phone' => $phone,
                    'status' => $spec['status'],
                ]
            );
            if ($person->user_id !== $user->id) {
                $person->update(['user_id' => $user->id]);
            }

            $this->ensureNameRfidCard(
                school: $school,
                person: $person,
                cardNumber: 'RFID-STF-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                status: $spec['status'] === 'active' ? IdentifierStatus::Active : IdentifierStatus::Retired,
                channel: CardChannel::Admin,
                actor: $actor,
                reason: $spec['status'] === 'active' ? null : 'Staf tidak lagi bertugas'
            );

            $staff->push($person);
        }

        return $staff;
    }

    /**
     * @param  Collection<int, Person>  $teachers
     * @return Collection<int, Subject>
     */
    private function seedSubjects(School $school, Collection $teachers): Collection
    {
        $subjectSpecs = [
            ['code' => 'MAT', 'unique_code' => 'mat-smpn1', 'name' => 'Matematika', 'teacher_idx' => 0, 'is_active' => true],
            ['code' => 'BIN', 'unique_code' => 'bin-smpn1', 'name' => 'Bahasa Indonesia', 'teacher_idx' => 2, 'is_active' => true],
            ['code' => 'BIG', 'unique_code' => 'big-smpn1', 'name' => 'Bahasa Inggris', 'teacher_idx' => 4, 'is_active' => true],
            ['code' => 'IPA', 'unique_code' => 'ipa-smpn1', 'name' => 'Ilmu Pengetahuan Alam', 'teacher_idx' => 3, 'is_active' => true],
            ['code' => 'IPS', 'unique_code' => 'ips-smpn1', 'name' => 'Ilmu Pengetahuan Sosial', 'teacher_idx' => 1, 'is_active' => true],
            ['code' => 'PKN', 'unique_code' => 'pkn-smpn1', 'name' => 'Pendidikan Pancasila & Kewarganegaraan', 'teacher_idx' => 6, 'is_active' => true],
            ['code' => 'PAI', 'unique_code' => 'pai-smpn1', 'name' => 'Pendidikan Agama & Budi Pekerti', 'teacher_idx' => 5, 'is_active' => true],
            ['code' => 'PJOK', 'unique_code' => 'pjok-smpn1', 'name' => 'Pendidikan Jasmani, Olahraga & Kesehatan', 'teacher_idx' => 7, 'is_active' => true],
            ['code' => 'INF', 'unique_code' => 'inf-smpn1', 'name' => 'Informatika', 'teacher_idx' => 8, 'is_active' => true],
            ['code' => 'SBD', 'unique_code' => 'sbd-smpn1', 'name' => 'Seni Budaya', 'teacher_idx' => 9, 'is_active' => true],
            ['code' => 'PRK', 'unique_code' => 'prk-smpn1', 'name' => 'Prakarya & Kewirausahaan', 'teacher_idx' => 10, 'is_active' => true],
            ['code' => 'BJR', 'unique_code' => 'bjr-smpn1', 'name' => 'Bahasa Daerah (Bahasa Jawa)', 'teacher_idx' => 11, 'is_active' => true],
            ['code' => 'BK', 'unique_code' => 'bk-smpn1', 'name' => 'Bimbingan & Konseling', 'teacher_idx' => 12, 'is_active' => true],
            ['code' => 'LIT', 'unique_code' => 'lit-smpn1', 'name' => 'Literasi & Numerasi', 'teacher_idx' => 13, 'is_active' => true],
            ['code' => 'P5', 'unique_code' => 'p5-smpn1', 'name' => 'Projek Penguatan Profil Pelajar Pancasila', 'teacher_idx' => 0, 'is_active' => true],
        ];

        $subjects = collect();
        foreach ($subjectSpecs as $spec) {
            $teacher = $teachers->get($spec['teacher_idx']);
            $subject = Subject::firstOrCreate(
                ['school_id' => $school->id, 'code' => $spec['code']],
                [
                    'unique_code' => $spec['unique_code'],
                    'name' => $spec['name'],
                    'default_teacher_id' => $teacher?->id,
                    'is_active' => $spec['is_active'],
                ]
            );
            $subjects->push($subject);
        }

        return $subjects;
    }

    /**
     * @param  Collection<int, ClassGroup>  $classGroups
     * @param  Collection<int, Subject>  $subjects
     * @param  Collection<int, Person>  $teachers
     * @return Collection<int, TimetableSession>
     */
    private function seedTimetableSessions(
        School $school,
        AcademicYear $activeYear,
        Collection $classGroups,
        Collection $subjects,
        Collection $teachers
    ): Collection {
        $slots = [
            ['07:15:00', '08:45:00'],
            ['09:00:00', '10:30:00'],
            ['10:45:00', '12:15:00'],
            ['13:00:00', '14:15:00'],
        ];

        $sessions = collect();
        $subjectCount = $subjects->count();

        foreach ($classGroups as $classIndex => $classGroup) {
            // Monday (1) to Friday (5): 3 sessions/day per class covering all 15 subjects
            for ($day = 1; $day <= 5; $day++) {
                for ($slotIdx = 0; $slotIdx < 3; $slotIdx++) {
                    $subjectPos = ($day - 1) * 3 + $slotIdx;
                    $rotatedSubject = $subjects->get(($subjectPos + $classIndex) % $subjectCount);
                    $teacherId = $rotatedSubject->default_teacher_id ?? $teachers->first()?->id;

                    // Ensure primary teacher (Dra. Endang) has her first morning slot in 7-A across weekdays for easy testing
                    if ($classIndex === 0 && $slotIdx === 0) {
                        $rotatedSubject = $subjects->get(0); // Matematika
                        $teacherId = $teachers->get(0)?->id;
                    }

                    $session = TimetableSession::firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'academic_year_id' => $activeYear->id,
                            'class_group_id' => $classGroup->id,
                            'day_of_week' => $day,
                            'start_time' => $slots[$slotIdx][0],
                        ],
                        [
                            'subject_id' => $rotatedSubject->id,
                            'teacher_id' => $teacherId,
                            'end_time' => $slots[$slotIdx][1],
                            'room' => 'Ruang '.$classGroup->name,
                            'is_active' => true,
                        ]
                    );
                    $sessions->push($session);
                }
            }

            // Saturday (6) P5 / Literasi session (and 1 inactive example on slot 4 for class 0)
            $p5Subject = $subjects->last();
            $sessions->push(TimetableSession::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'academic_year_id' => $activeYear->id,
                    'class_group_id' => $classGroup->id,
                    'day_of_week' => 6,
                    'start_time' => '07:30:00',
                ],
                [
                    'subject_id' => $p5Subject->id,
                    'teacher_id' => $classGroup->homeroom_teacher_id ?? $teachers->first()?->id,
                    'end_time' => '09:30:00',
                    'room' => 'Aula / Ruang '.$classGroup->name,
                    'is_active' => true,
                ]
            ));
        }

        // One inactive timetable session for status coverage
        $firstClass = $classGroups->first();
        if ($firstClass) {
            TimetableSession::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'academic_year_id' => $activeYear->id,
                    'class_group_id' => $firstClass->id,
                    'day_of_week' => 5,
                    'start_time' => $slots[3][0],
                ],
                [
                    'subject_id' => $subjects->get(13)->id,
                    'teacher_id' => $teachers->get(13)?->id,
                    'end_time' => $slots[3][1],
                    'room' => 'Perpustakaan',
                    'is_active' => false,
                ]
            );
        }

        return $sessions;
    }

    /**
     * @return Collection<int, CardBatch>
     */
    private function seedCardBatchesAndStock(School $school, User $actor): Collection
    {
        $batch1 = CardBatch::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Batch Kartu Siswa 2026-Q1'],
            [
                'quantity' => 110,
                'received_at' => now()->subDays(45),
                'created_by' => $actor->id,
            ]
        );

        $batch2 = CardBatch::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Batch Kartu Cadangan 2026-Q2'],
            [
                'quantity' => 15,
                'received_at' => now()->subDays(7),
                'created_by' => $actor->id,
            ]
        );

        // 15 blank unassigned RFID stock cards ready for Rapid Enrolment / CardService::assign()
        for ($i = 1; $i <= 15; $i++) {
            $rawUid = 'STOCK2026'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $hash = Identifier::hashCredential($rawUid, $school->rfid_pepper);

            Identifier::firstOrCreate(
                ['school_id' => $school->id, 'credential_hash' => $hash],
                [
                    'person_id' => null,
                    'type' => 'rfid_card',
                    'card_number' => 'BLK-2026-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'raw_preview' => '****'.substr($rawUid, -4),
                    'status' => IdentifierStatus::Unassigned->value,
                    'assigned_at' => now()->subDays(7),
                    'assigned_by' => $actor->id,
                    'registration_channel' => CardChannel::Admin->value,
                    'batch_id' => $batch2->id,
                ]
            );
        }

        return collect([$batch1, $batch2]);
    }

    /**
     * @param  Collection<int, ClassGroup>  $classGroups
     * @param  Collection<int, CardBatch>  $batches
     * @return array{0: Collection<int, Person>, 1: Collection<int, Guardian>}
     */
    private function seedStudentsAndGuardians(
        School $school,
        Collection $classGroups,
        Collection $batches,
        User $adminUser,
        User $tuUser,
        string $passwordHash
    ): array {
        $maleFirst = ['Ahmad', 'Bagus', 'Cahyo', 'Dimas', 'Erlangga', 'Fajar', 'Galih', 'Hafiz', 'Ilham', 'Joko', 'Kevin', 'Lukman', 'Maulana', 'Naufal', 'Omar', 'Prasetyo', 'Qori', 'Raka', 'Satria', 'Taufik'];
        $femaleFirst = ['Aisyah', 'Bella', 'Citra', 'Dinda', 'Elsa', 'Fatimah', 'Gita', 'Hana', 'Intan', 'Jasmine', 'Kartika', 'Laila', 'Melati', 'Nadia', 'Olivia', 'Putri', 'Qonita', 'Rani', 'Salsabila', 'Tiara'];
        $middleNames = ['Pratama', 'Azzahra', 'Saputra', 'Kurnia', 'Wibowo', 'Permata', 'Ramadhan', 'Maharani', 'Nugraha', 'Lestari'];
        $lastNames = ['Santoso', 'Wijaya', 'Hidayat', 'Kusuma', 'Utomo', 'Hartono', 'Purnomo', 'Setiadi', 'Gunawan', 'Siregar'];

        $guardianTitlesMale = ['Bambang', 'Slamet', 'Haryono', 'Sutrisno', 'Mulyono', 'Sudirman', 'Hermawan', 'Tono', 'Widodo', 'Rahmat'];
        $guardianTitlesFemale = ['Sri', 'Siti', 'Ratna', 'Dewi', 'Endah', 'Wati', 'Ani', 'Yuni', 'Rina', 'Lilis'];
        $addressPrefs = ['Ayah', 'Bunda', 'Bapak', 'Ibu', 'Ayah/Bunda'];

        $students = collect();
        $guardians = collect();
        $batch1 = $batches->first();
        $classCount = $classGroups->count();

        for ($i = 1; $i <= 100; $i++) {
            $isMale = $i % 2 === 1;
            $firstPool = $isMale ? $maleFirst : $femaleFirst;

            // Deterministic unique combination across all 100 students (10 middle x 10 last = 100 unique pairs!)
            $pairIdx = $i - 1;
            $first = $firstPool[$pairIdx % count($firstPool)];
            $middle = $middleNames[intdiv($pairIdx, 10) % count($middleNames)];
            $last = $lastNames[$pairIdx % count($lastNames)];
            $studentName = "{$first} {$middle} {$last}";

            // Distribute across 9 normal classes (7-A..9-C)
            $classGroup = $classGroups->get($pairIdx % $classCount);
            if ($i === 95 || $i === 96) {
                $classGroup = $classGroups->get(6); // 9-A for graduated
            } elseif ($i === 97 || $i === 98) {
                $classGroup = $classGroups->get(3); // 8-A for transferred
            } elseif ($i === 99 || $i === 100) {
                $classGroup = $classGroups->get(2); // 7-C for inactive
            }

            $status = match (true) {
                $i === 95 || $i === 96 => 'graduated',
                $i === 97 || $i === 98 => 'transferred',
                $i === 99 || $i === 100 => 'inactive',
                default => 'active',
            };

            $nis = 'NIS-2026'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $studentEmail = 'siswa'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'@student.smpn1sby.sch.id';
            $studentPhone = '08560000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            $student = Person::firstOrCreate(
                ['school_id' => $school->id, 'identifier_number' => $nis],
                [
                    'class_group_id' => $classGroup->id,
                    'type' => 'student',
                    'name' => $studentName,
                    'nickname' => $first,
                    'gender' => $isMale ? 'male' : 'female',
                    'email' => $studentEmail,
                    'phone' => $studentPhone,
                    'status' => $status,
                ]
            );

            // Unique Parent/Guardian for each of the 100 students
            $relType = match ($i % 5) {
                0 => 'guardian',
                1, 3 => 'father',
                default => 'mother',
            };
            $gPrefix = $relType === 'mother'
                ? $guardianTitlesFemale[$pairIdx % count($guardianTitlesFemale)]
                : $guardianTitlesMale[$pairIdx % count($guardianTitlesMale)];
            $guardianName = "{$gPrefix} {$middle} {$last} ".str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $guardianPhone = '08130000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $guardianEmail = 'wali'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'@parent.test';

            $guardianUserId = null;
            if ($i <= 10) {
                $gUser = User::firstOrCreate(
                    ['email' => $guardianEmail],
                    [
                        'school_id' => $school->id,
                        'name' => $guardianName,
                        'password' => $passwordHash,
                        'role' => RoleEnum::Guardian->value,
                        'phone' => $guardianPhone,
                        'locale' => 'id',
                        'address_preference' => $addressPrefs[$pairIdx % count($addressPrefs)],
                        'is_active' => true,
                    ]
                );
                if (! $gUser->hasRole(RoleEnum::Guardian->value)) {
                    $gUser->assignRole(RoleEnum::Guardian->value);
                }
                $guardianUserId = $gUser->id;
            }

            $guardian = Guardian::firstOrCreate(
                ['school_id' => $school->id, 'phone' => $guardianPhone],
                [
                    'user_id' => $guardianUserId,
                    'name' => $guardianName,
                    'relationship' => $relType,
                    'address_preference' => $addressPrefs[$pairIdx % count($addressPrefs)],
                    'email' => $guardianEmail,
                    'address' => "Jl. Ketintang Permai Blok {$classGroup->name} No. {$i}, Surabaya",
                ]
            );
            $guardian->persons()->syncWithoutDetaching([$student->id => ['is_primary' => true]]);

            // RFID Card Lifecycle Coverage (all cards use Person Name as raw UID)
            $channels = [CardChannel::Admin, CardChannel::Rapid, CardChannel::Import, CardChannel::Kiosk];
            $channel = $channels[$pairIdx % count($channels)];
            $cardNumber = 'RFID-STD-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);

            if ($i <= 86) {
                $this->ensureNameRfidCard($school, $student, $cardNumber, IdentifierStatus::Active, $channel, $adminUser, null, $batch1?->id);
            } elseif ($i === 87 || $i === 88) {
                // Old replaced card + new active card (active uses student's name)
                $oldRaw = 'OLD'.$nis;
                $oldCard = Identifier::firstOrCreate(
                    ['school_id' => $school->id, 'credential_hash' => Identifier::hashCredential($oldRaw, $school->rfid_pepper)],
                    [
                        'person_id' => $student->id,
                        'type' => 'rfid_card',
                        'card_number' => $cardNumber.'-OLD',
                        'raw_preview' => '****'.substr($oldRaw, -4),
                        'status' => IdentifierStatus::Replaced->value,
                        'status_reason' => 'Kartu lama rusak fisik, diganti baru',
                        'status_changed_at' => now()->subDays(12),
                        'status_changed_by' => $tuUser->id,
                        'assigned_at' => now()->subDays(40),
                        'assigned_by' => $adminUser->id,
                        'registration_channel' => CardChannel::Admin->value,
                        'batch_id' => $batch1?->id,
                    ]
                );
                $this->ensureHistory($school, $oldCard, IdentifierStatus::Active->value, IdentifierStatus::Replaced->value, 'Kartu diganti karena rusak', $tuUser);

                $this->ensureNameRfidCard($school, $student, $cardNumber.'-NEW', IdentifierStatus::Active, CardChannel::Admin, $tuUser, null, $batch1?->id);
            } elseif ($i === 89 || $i === 90) {
                // Suspended card + open CardReport from Guardian
                $suspendedCard = $this->ensureNameRfidCard(
                    $school,
                    $student,
                    $cardNumber,
                    IdentifierStatus::Suspended,
                    CardChannel::ParentReport,
                    $adminUser,
                    'Dilaporkan hilang sementara oleh wali murid',
                    $batch1?->id
                );
                $this->ensureHistory($school, $suspendedCard, IdentifierStatus::Active->value, IdentifierStatus::Suspended->value, 'Laporan kartu hilang dari aplikasi wali', $adminUser);

                CardReport::firstOrCreate(
                    ['client_request_id' => '00000000-0000-4000-8000-0000000000'.$i],
                    [
                        'school_id' => $school->id,
                        'identifier_id' => $suspendedCard->id,
                        'reported_by_guardian_id' => $guardian->id,
                        'reason' => 'Kartu tertinggal di angkutan umum',
                        'status' => 'open',
                    ]
                );
            } elseif ($i === 91 || $i === 92) {
                // Blocked card + resolved CardReport
                $blockedCard = $this->ensureNameRfidCard(
                    $school,
                    $student,
                    $cardNumber,
                    IdentifierStatus::Blocked,
                    CardChannel::Admin,
                    $tuUser,
                    'Kartu hilang permanen dan diblokir',
                    $batch1?->id
                );
                $this->ensureHistory($school, $blockedCard, IdentifierStatus::Active->value, IdentifierStatus::Blocked->value, 'Diblokir permanen setelah konfirmasi hilang', $tuUser);

                CardReport::firstOrCreate(
                    ['client_request_id' => '00000000-0000-4000-8000-0000000000'.$i],
                    [
                        'school_id' => $school->id,
                        'identifier_id' => $blockedCard->id,
                        'reported_by_guardian_id' => $guardian->id,
                        'reason' => 'Kartu hilang di taman kota',
                        'status' => 'resolved',
                        'resolved_by' => $tuUser->id,
                        'resolved_at' => now()->subDays(3),
                    ]
                );
            } elseif ($i === 93 || $i === 94) {
                // Intentionally no card (for Rapid Enrolment & "No Card" report testing)
            } else {
                // Students #95..#100 (graduated / transferred / inactive) have retired cards
                $retiredCard = $this->ensureNameRfidCard(
                    $school,
                    $student,
                    $cardNumber,
                    IdentifierStatus::Retired,
                    CardChannel::System,
                    $adminUser,
                    'Siswa berstatus '.$status,
                    $batch1?->id
                );
                $this->ensureHistory($school, $retiredCard, IdentifierStatus::Active->value, IdentifierStatus::Retired->value, 'Otomatis dipensiunkan karena status '.$status, $adminUser);
            }

            // Biometric Consents & Biometric Identifiers (granted & revoked across scopes)
            if ($i <= 4) {
                $scope = match ($i) {
                    1 => 'all',
                    2 => 'fingerprint',
                    3 => 'face',
                    default => 'all',
                };
                $consentStatus = $i === 4 ? 'revoked' : 'granted';

                BiometricConsent::firstOrCreate(
                    ['school_id' => $school->id, 'person_id' => $student->id, 'scope' => $scope],
                    [
                        'guardian_id' => $guardian->id,
                        'status' => $consentStatus,
                        'granted_at' => now()->subDays(30),
                        'revoked_at' => $consentStatus === 'revoked' ? now()->subDays(5) : null,
                        'revoked_reason' => $consentStatus === 'revoked' ? 'Wali mencabut izin biometrik' : null,
                        'ip_address' => '127.0.0.1',
                        'user_agent' => 'SchoolAbsen-Parent/1.0',
                    ]
                );

                if ($consentStatus === 'granted') {
                    if (in_array($scope, ['all', 'fingerprint'], true)) {
                        Identifier::firstOrCreate(
                            ['school_id' => $school->id, 'credential_hash' => Identifier::hashCredential("FP-{$nis}", $school->rfid_pepper)],
                            [
                                'person_id' => $student->id,
                                'type' => 'fingerprint',
                                'raw_preview' => "FP-{$i}",
                                'template_data' => base64_encode("simulated-fp-template-{$nis}"),
                                'quality_score' => 92,
                                'status' => IdentifierStatus::Active->value,
                                'assigned_at' => now()->subDays(28),
                                'assigned_by' => $adminUser->id,
                                'registration_channel' => CardChannel::Admin->value,
                            ]
                        );
                    }
                    if (in_array($scope, ['all', 'face'], true)) {
                        Identifier::firstOrCreate(
                            ['school_id' => $school->id, 'credential_hash' => Identifier::hashCredential("FACE-{$nis}", $school->rfid_pepper)],
                            [
                                'person_id' => $student->id,
                                'type' => 'face',
                                'raw_preview' => "FACE-{$i}",
                                'template_data' => json_encode([0.12, -0.04, 0.31, 0.08]),
                                'quality_score' => 95,
                                'status' => IdentifierStatus::Active->value,
                                'assigned_at' => now()->subDays(28),
                                'assigned_by' => $adminUser->id,
                                'registration_channel' => CardChannel::Admin->value,
                            ]
                        );
                    }
                }
            }

            $students->push($student);
            $guardians->push($guardian);
        }

        return [$students, $guardians];
    }

    /**
     * @return Collection<int, Device>
     */
    private function seedDevices(School $school): Collection
    {
        $specs = [
            [
                'device_uuid' => 'KIOSK-GATE-01',
                'name' => 'Gerbang Utama (Kiosk 1)',
                'location' => 'Main Gate Entrance',
                'type' => 'kiosk',
                'status' => 'online',
                'heartbeat' => now()->subMinutes(1),
                'sync' => now()->subMinutes(1),
                'version' => '1.2.0-pwa',
            ],
            [
                'device_uuid' => 'KIOSK-GATE-02',
                'name' => 'Gerbang Belakang (Kiosk 2)',
                'location' => 'Back Gate Entrance',
                'type' => 'kiosk',
                'status' => 'online',
                'heartbeat' => now()->subMinutes(2),
                'sync' => now()->subMinutes(2),
                'version' => '1.2.0-pwa',
            ],
            [
                'device_uuid' => 'HANDHELD-PIKET-01',
                'name' => 'Pos Piket Guru (Handheld)',
                'location' => 'Ruang Piket',
                'type' => 'handheld',
                'status' => 'offline',
                'heartbeat' => now()->subHours(3),
                'sync' => now()->subHours(3),
                'version' => '1.1.4-android',
            ],
            [
                'device_uuid' => 'MOBILE-GATE-03',
                'name' => 'Gerbang Timur (Maintenance)',
                'location' => 'East Gate',
                'type' => 'mobile',
                'status' => 'maintenance',
                'heartbeat' => now()->subDay(),
                'sync' => now()->subDay(),
                'version' => '1.1.0-pwa',
            ],
        ];

        $devices = collect();
        foreach ($specs as $spec) {
            $devices->push(Device::firstOrCreate(
                ['school_id' => $school->id, 'device_uuid' => $spec['device_uuid']],
                [
                    'name' => $spec['name'],
                    'location' => $spec['location'],
                    'type' => $spec['type'],
                    'status' => $spec['status'],
                    'last_heartbeat_at' => $spec['heartbeat'],
                    'last_sync_at' => $spec['sync'],
                    'client_version' => $spec['version'],
                ]
            ));
        }

        return $devices;
    }

    /**
     * @param  Collection<int, Grade>  $grades
     * @return Collection<int, Schedule>
     */
    private function seedSchedules(School $school, Collection $grades): Collection
    {
        $schedules = collect();

        for ($day = 1; $day <= 7; $day++) {
            $isActive = $day <= 5;
            $checkoutStart = $day === 5 ? '11:30:00' : '14:00:00';

            $schedules->push(Schedule::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'day_of_week' => $day,
                    'grade_id' => null,
                    'class_group_id' => null,
                ],
                [
                    'name' => $isActive ? 'Jadwal Reguler' : 'Akhir Pekan',
                    'checkin_start' => '06:00:00',
                    'checkin_cutoff' => '07:00:00',
                    'checkin_end' => '08:00:00',
                    'checkout_start' => $checkoutStart,
                    'checkout_end' => '17:00:00',
                    'is_active' => $isActive,
                ]
            ));
        }

        // Grade 9 extra exam/bimbel schedule on Monday
        $grade9 = $grades->get(9);
        if ($grade9) {
            Schedule::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'day_of_week' => 1,
                    'grade_id' => $grade9->id,
                    'class_group_id' => null,
                ],
                [
                    'name' => 'Jadwal Kelas 9 (Tambahan)',
                    'checkin_start' => '06:00:00',
                    'checkin_cutoff' => '07:00:00',
                    'checkin_end' => '08:00:00',
                    'checkout_start' => '15:30:00',
                    'checkout_end' => '17:30:00',
                    'is_active' => true,
                ]
            );
        }

        return $schedules;
    }

    /**
     * @param  Collection<int, Schedule>  $schedules
     */
    private function seedCalendarDays(School $school, AcademicYear $activeYear, Collection $schedules): void
    {
        $today = CarbonImmutable::now($school->timezone);
        $entries = [
            ['date' => $today->subDays(15)->toDateString(), 'type' => 'regular', 'description' => 'Hari Efektif Belajar', 'is_school_day' => true],
            ['date' => $today->addDays(7)->toDateString(), 'type' => 'event', 'description' => 'Peringatan Hari Pendidikan', 'is_school_day' => true],
            ['date' => $today->addDays(14)->toDateString(), 'type' => 'exam', 'description' => 'Asesmen Tengah Semester', 'is_school_day' => true],
            ['date' => $today->addDays(21)->toDateString(), 'type' => 'holiday', 'description' => 'Hari Libur Nasional', 'is_school_day' => false],
        ];

        $customSchedule = $schedules->first();
        foreach ($entries as $entry) {
            $existing = CalendarDay::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereDate('date', $entry['date'])
                ->first();

            if (! $existing) {
                CalendarDay::create([
                    'school_id' => $school->id,
                    'date' => $entry['date'],
                    'academic_year_id' => $activeYear->id,
                    'type' => $entry['type'],
                    'description' => $entry['description'],
                    'is_school_day' => $entry['is_school_day'],
                    'custom_schedule_id' => $entry['type'] === 'exam' ? $customSchedule?->id : null,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Person>  $students
     * @param  Collection<int, Guardian>  $guardians
     * @param  Collection<int, Person>  $teachers
     * @param  Collection<int, Person>  $staffMembers
     * @param  Collection<int, Device>  $devices
     * @param  Collection<int, TimetableSession>  $sessions
     */
    private function seedAttendanceAndOperations(
        School $school,
        AcademicYear $activeYear,
        Collection $students,
        Collection $guardians,
        Collection $teachers,
        Collection $staffMembers,
        Collection $devices,
        Collection $sessions,
        User $adminUser,
        User $tuUser
    ): void {
        $today = CarbonImmutable::now($school->timezone);
        $kiosk1 = $devices->get(0);
        $kiosk2 = $devices->get(1);
        $handheld = $devices->get(2);

        $activeStudents = $students->where('status', 'active')->values();
        $activeStaffPool = $teachers->merge($staffMembers)->where('status', 'active')->values();

        // Build dates: last 10 days + today (skipping Sundays for historical days)
        $dates = [];
        for ($d = 10; $d >= 1; $d--) {
            $candidate = $today->subDays($d);
            if ($candidate->dayOfWeekIso <= 6) {
                $dates[] = $candidate;
            }
        }
        $dates[] = $today;

        $firstInEventMap = [];
        foreach ($dates as $dayOffset => $dateObj) {
            $dateStr = $dateObj->toDateString();
            $isToday = $dateStr === $today->toDateString();

            foreach ($activeStudents as $sIdx => $student) {
                // Leave last 6 active students unscanned today so "Not Scanned" appears in charts & watchlist
                if ($isToday && $sIdx >= ($activeStudents->count() - 6)) {
                    continue;
                }

                $bucket = ($sIdx + $dayOffset) % 20;
                $status = match (true) {
                    $bucket === 0 => 'absent',
                    $bucket === 1 => 'sick',
                    $bucket === 2 => 'excused',
                    $bucket >= 3 && $bucket <= 5 => 'late',
                    default => 'present',
                };

                $inTime = null;
                $outTime = null;
                $lateMinutes = 0;
                $earlyMinutes = 0;
                $firstEvent = null;
                $lastEvent = null;

                if (in_array($status, ['present', 'late'], true)) {
                    $minuteOffset = $status === 'late' ? (5 + ($sIdx % 25)) : (($sIdx * 3) % 45);
                    $inTime = $status === 'late'
                        ? $dateObj->setTime(7, $minuteOffset, 10)
                        : $dateObj->setTime(6, 15 + $minuteOffset, 20);
                    $lateMinutes = $status === 'late' ? $minuteOffset : 0;

                    $device = $sIdx % 2 === 0 ? $kiosk1 : $kiosk2;
                    $credHash = Identifier::hashCredential($student->name, $school->rfid_pepper);

                    $firstEvent = AttendanceEvent::firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'client_event_id' => (string) Str::uuid(),
                        ],
                        [
                            'device_id' => $device?->id,
                            'person_id' => $student->id,
                            'credential_hash' => $credHash,
                            'scanned_at' => $inTime,
                            'received_at' => $inTime->addSeconds(2),
                            'status' => 'accepted',
                            'source' => $sIdx === 10 && $isToday ? 'manual' : 'kiosk',
                        ]
                    );

                    if (! $isToday) {
                        $outTime = $dateObj->setTime(14, 5 + ($sIdx % 30), 0);
                        $earlyMinutes = $sIdx === 12 ? 20 : 0;
                        $lastEvent = AttendanceEvent::firstOrCreate(
                            [
                                'school_id' => $school->id,
                                'client_event_id' => (string) Str::uuid(),
                            ],
                            [
                                'device_id' => $device?->id,
                                'person_id' => $student->id,
                                'credential_hash' => $credHash,
                                'scanned_at' => $outTime,
                                'received_at' => $outTime->addSeconds(2),
                                'status' => 'accepted',
                                'source' => 'kiosk',
                            ]
                        );
                    }
                }

                $isManualOverride = $isToday && $sIdx === 10;
                $attendanceDay = AttendanceDay::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('person_id', $student->id)
                    ->whereDate('date', $dateStr)
                    ->first();

                if (! $attendanceDay) {
                    $attendanceDay = AttendanceDay::create([
                        'school_id' => $school->id,
                        'person_id' => $student->id,
                        'date' => $dateStr,
                        'academic_year_id' => $activeYear->id,
                        'status' => $status,
                        'first_in_event_id' => $firstEvent?->id,
                        'last_out_event_id' => $lastEvent?->id,
                        'in_time' => $inTime,
                        'out_time' => $outTime,
                        'late_minutes' => $lateMinutes,
                        'early_departure_minutes' => $earlyMinutes,
                        'is_manual_override' => $isManualOverride,
                        'notes' => $isManualOverride ? 'Koreksi manual oleh TU' : null,
                    ]);
                }

                if ($isManualOverride) {
                    AttendanceAdjustment::firstOrCreate(
                        [
                            'school_id' => $school->id,
                            'attendance_day_id' => $attendanceDay->id,
                        ],
                        [
                            'adjusted_by_user_id' => $tuUser->id,
                            'previous_status' => 'absent',
                            'new_status' => $status,
                            'reason' => 'Siswa datang namun kartu tertinggal, dikonfirmasi piket',
                            'created_at' => $today->setTime(8, 15),
                        ]
                    );
                }

                if ($isToday && $firstEvent && count($firstInEventMap) < 4) {
                    $firstInEventMap[] = $firstEvent;
                }
            }

            // Staff & Teacher daily attendance
            foreach ($activeStaffPool as $tIdx => $staffPerson) {
                if ($isToday && $tIdx >= ($activeStaffPool->count() - 2)) {
                    continue;
                }

                $staffStatus = $tIdx % 7 === 0 ? 'late' : 'present';
                $inTime = $staffStatus === 'late'
                    ? $dateObj->setTime(7, 12, 0)
                    : $dateObj->setTime(6, 35 + ($tIdx % 20), 0);
                $credHash = Identifier::hashCredential($staffPerson->name, $school->rfid_pepper);

                $event = AttendanceEvent::firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'client_event_id' => (string) Str::uuid(),
                    ],
                    [
                        'device_id' => $kiosk1?->id,
                        'person_id' => $staffPerson->id,
                        'credential_hash' => $credHash,
                        'scanned_at' => $inTime,
                        'received_at' => $inTime->addSeconds(1),
                        'status' => 'accepted',
                        'source' => $tIdx % 3 === 0 ? 'mobile' : 'kiosk',
                    ]
                );

                $existingStaffDay = AttendanceDay::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('person_id', $staffPerson->id)
                    ->whereDate('date', $dateStr)
                    ->exists();

                if (! $existingStaffDay) {
                    AttendanceDay::create([
                        'school_id' => $school->id,
                        'person_id' => $staffPerson->id,
                        'date' => $dateStr,
                        'academic_year_id' => $activeYear->id,
                        'status' => $staffStatus,
                        'first_in_event_id' => $event->id,
                        'in_time' => $inTime,
                        'out_time' => $isToday ? null : $dateObj->setTime(15, 30, 0),
                        'late_minutes' => $staffStatus === 'late' ? 12 : 0,
                    ]);
                }
            }
        }

        // Duplicate & Rejected Events (including Unassigned Card Scans for UnassignedCardsQueue!)
        $duplicateStudent = $activeStudents->first();
        if ($duplicateStudent) {
            AttendanceEvent::firstOrCreate(
                ['school_id' => $school->id, 'client_event_id' => '22222222-2222-4222-8222-222222222201'],
                [
                    'device_id' => $kiosk1?->id,
                    'person_id' => $duplicateStudent->id,
                    'credential_hash' => Identifier::hashCredential($duplicateStudent->name, $school->rfid_pepper),
                    'scanned_at' => $today->setTime(6, 46, 0),
                    'received_at' => $today->setTime(6, 46, 2),
                    'status' => 'duplicate',
                    'reject_reason' => 'debounce_window',
                    'source' => 'kiosk',
                ]
            );
        }

        foreach (['UNKNOWN-CARD-AA11', 'UNKNOWN-CARD-BB22', 'UNASSIGNED-CARD-CC33'] as $idx => $unknownUid) {
            $reason = $idx === 2 ? 'card_unassigned' : 'unrecognized_credential';
            AttendanceEvent::firstOrCreate(
                ['school_id' => $school->id, 'client_event_id' => '22222222-2222-4222-8222-22222222221'.$idx],
                [
                    'device_id' => $kiosk2?->id,
                    'person_id' => null,
                    'credential_hash' => Identifier::hashCredential($unknownUid, $school->rfid_pepper),
                    'scanned_at' => $today->subMinutes(10 + ($idx * 5)),
                    'received_at' => $today->subMinutes(10 + ($idx * 5)),
                    'status' => 'rejected',
                    'reject_reason' => $reason,
                    'source' => 'kiosk',
                ]
            );
        }

        // Session Attendances for today's / recent sessions (for 7-A and other classes)
        $targetSessions = $sessions->where('day_of_week', min($today->dayOfWeekIso, 5))->take(6);
        foreach ($targetSessions as $sessIdx => $session) {
            $classStudents = $activeStudents->where('class_group_id', $session->class_group_id)->values();
            foreach ($classStudents as $csIdx => $student) {
                $sessStatus = match ($csIdx % 6) {
                    0, 1, 2 => 'present',
                    3 => 'late',
                    4 => 'sick',
                    default => 'absent',
                };
                $sessSource = match ($sessIdx % 3) {
                    0 => 'derived_gate',
                    1 => 'teacher_mark',
                    default => 'manual_adjustment',
                };

                $existingSessionAtt = SessionAttendance::withoutSchoolScope()
                    ->where('timetable_session_id', $session->id)
                    ->where('person_id', $student->id)
                    ->whereDate('date', $today->toDateString())
                    ->exists();

                if (! $existingSessionAtt) {
                    SessionAttendance::create([
                        'timetable_session_id' => $session->id,
                        'person_id' => $student->id,
                        'date' => $today->toDateString(),
                        'school_id' => $school->id,
                        'status' => $sessStatus,
                        'source' => $sessSource,
                        'marked_by_user_id' => $teachers->first()->user_id ?? $adminUser->id,
                    ]);
                }
            }
        }

        // Leave Requests covering all types (sick, excused, permit) and statuses (pending, approved, rejected)
        $leaveSpecs = [
            ['idx' => 0, 'type' => 'sick', 'status' => 'pending', 'reason' => 'Demam tinggi sejak tadi malam'],
            ['idx' => 1, 'type' => 'excused', 'status' => 'pending', 'reason' => 'Acara keluarga di luar kota'],
            ['idx' => 2, 'type' => 'permit', 'status' => 'pending', 'reason' => 'Mengikuti lomba olimpiade tingkat kota'],
            ['idx' => 3, 'type' => 'sick', 'status' => 'approved', 'reason' => 'Sakit flu dengan surat dokter'],
            ['idx' => 4, 'type' => 'excused', 'status' => 'approved', 'reason' => 'Mengurus dokumen kependudukan'],
            ['idx' => 5, 'type' => 'permit', 'status' => 'rejected', 'reason' => 'Izin tanpa keterangan jelas'],
        ];
        foreach ($leaveSpecs as $spec) {
            $student = $activeStudents->get($spec['idx']);
            $guardian = $guardians->get($spec['idx']);
            if (! $student || ! $guardian) {
                continue;
            }

            LeaveRequest::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'client_request_id' => '33333333-3333-4333-8333-33333333330'.$spec['idx'],
                ],
                [
                    'person_id' => $student->id,
                    'guardian_id' => $guardian->id,
                    'type' => $spec['type'],
                    'start_date' => $today->toDateString(),
                    'end_date' => $today->addDays(1)->toDateString(),
                    'reason' => $spec['reason'],
                    'status' => $spec['status'],
                    'reviewed_by_user_id' => $spec['status'] === 'pending' ? null : $adminUser->id,
                    'reviewed_at' => $spec['status'] === 'pending' ? null : now()->subHours(2),
                    'rejection_reason' => $spec['status'] === 'rejected' ? 'Harap melampirkan surat keterangan resmi' : null,
                ]
            );
        }

        // Anomalies covering all types, severities, and statuses
        $anomalySpecs = [
            ['type' => 'clock_drift', 'severity' => 'high', 'status' => 'pending', 'device' => $kiosk2, 'person' => $activeStudents->get(0), 'details' => ['drift_seconds' => 185]],
            ['type' => 'unknown_credential', 'severity' => 'medium', 'status' => 'investigating', 'device' => $kiosk1, 'person' => null, 'details' => ['raw_preview' => '****AA11']],
            ['type' => 'impossible_travel', 'severity' => 'critical', 'status' => 'pending', 'device' => $handheld, 'person' => $activeStudents->get(1), 'details' => ['gap_seconds' => 12]],
            ['type' => 'rapid_duplicate', 'severity' => 'low', 'status' => 'resolved', 'device' => $kiosk1, 'person' => $activeStudents->get(2), 'details' => ['tap_count' => 4]],
            ['type' => 'clock_drift', 'severity' => 'low', 'status' => 'dismissed', 'device' => $kiosk2, 'person' => null, 'details' => ['drift_seconds' => 125]],
        ];

        if (Anomaly::withoutSchoolScope()->where('school_id', $school->id)->count() === 0) {
            foreach ($anomalySpecs as $idx => $spec) {
                Anomaly::create([
                    'school_id' => $school->id,
                    'attendance_event_id' => $firstInEventMap[$idx]->id ?? null,
                    'person_id' => $spec['person']?->id,
                    'device_id' => $spec['device']?->id,
                    'type' => $spec['type'],
                    'severity' => $spec['severity'],
                    'details' => $spec['details'],
                    'status' => $spec['status'],
                    'resolved_by_user_id' => in_array($spec['status'], ['resolved', 'dismissed'], true) ? $tuUser->id : null,
                    'resolved_at' => in_array($spec['status'], ['resolved', 'dismissed'], true) ? now()->subHour() : null,
                    'resolution_notes' => $spec['status'] === 'resolved' ? 'Waktu perangkat telah disinkronkan via NTP' : ($spec['status'] === 'dismissed' ? 'False positive saat uji coba perangkat' : null),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Grade>  $grades
     * @param  Collection<int, ClassGroup>  $classGroups
     * @param  Collection<int, Guardian>  $guardians
     * @param  Collection<int, Person>  $students
     */
    private function seedCommunicationsAndLogs(
        School $school,
        Collection $grades,
        Collection $classGroups,
        Collection $guardians,
        User $adminUser,
        Collection $students
    ): void {
        $annAll = Announcement::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Pengumuman Jadwal Asesmen Tengah Semester'],
            [
                'created_by_user_id' => $adminUser->id,
                'content' => 'Diberitahukan kepada seluruh wali murid bahwa Asesmen Tengah Semester akan dilaksanakan mulai dua pekan mendatang.',
                'target_type' => 'all',
                'target_id' => null,
                'published_at' => now()->subDays(2),
                'status' => 'sent',
                'total_recipients' => 100,
                'sent_count' => 98,
                'failed_count' => 2,
            ]
        );

        Announcement::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Sosialisasi Pemantapan Ujian Kelas 9'],
            [
                'created_by_user_id' => $adminUser->id,
                'content' => 'Wali murid kelas 9 dimohon hadir pada pertemuan koordinasi pemantapan ujian hari Sabtu pukul 09.00 WIB.',
                'target_type' => 'grade',
                'target_id' => $grades->get(9)?->id,
                'scheduled_at' => now()->addDays(2),
                'status' => 'scheduled',
            ]
        );

        Announcement::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Draf Jadwal Study Tour Kelas 7-A'],
            [
                'created_by_user_id' => $adminUser->id,
                'content' => 'Draf informasi kegiatan luar kelas untuk siswa kelas 7-A.',
                'target_type' => 'class',
                'target_id' => $classGroups->first()?->id,
                'status' => 'draft',
            ]
        );

        Announcement::firstOrCreate(
            ['school_id' => $school->id, 'title' => 'Ralat Agenda Kerja Bakti (Dibatalkan)'],
            [
                'created_by_user_id' => $adminUser->id,
                'content' => 'Agenda kerja bakti ditunda hingga pemberitahuan selanjutnya.',
                'target_type' => 'all',
                'status' => 'cancelled',
            ]
        );

        foreach ($guardians->take(5) as $guardian) {
            AnnouncementRead::firstOrCreate(
                ['announcement_id' => $annAll->id, 'guardian_id' => $guardian->id],
                ['read_at' => now()->subDay()]
            );

            $token = PushToken::firstOrCreate(
                ['token' => "demo-fcm-token-guardian-{$guardian->id}"],
                [
                    'school_id' => $school->id,
                    'tokenable_type' => Guardian::class,
                    'tokenable_id' => $guardian->id,
                    'platform' => $guardian->id % 2 === 0 ? 'ios' : 'android',
                    'device_name' => $guardian->id % 2 === 0 ? 'iPhone 15' : 'Samsung Galaxy A55',
                    'locale' => 'id',
                    'is_active' => true,
                    'last_used_at' => now()->subHours(2),
                ]
            );

            NotificationLog::firstOrCreate(
                ['school_id' => $school->id, 'push_token_id' => $token->id, 'title' => 'Presensi Masuk Sekolah'],
                [
                    'recipient_type' => Guardian::class,
                    'recipient_id' => $guardian->id,
                    'body' => 'Ananda telah tiba di sekolah tepat waktu.',
                    'payload' => ['type' => 'attendance_in'],
                    'status' => $guardian->id === $guardians->first()?->id ? 'failed' : 'sent',
                    'fcm_message_id' => $guardian->id === $guardians->first()?->id ? null : "fcm-msg-{$guardian->id}",
                    'error_message' => $guardian->id === $guardians->first()?->id ? 'Simulated transient FCM timeout' : null,
                    'sent_at' => now()->subHours(3),
                    'created_at' => now()->subHours(3),
                ]
            );
        }

        if (SyncChange::withoutSchoolScope()->where('school_id', $school->id)->count() === 0 && $students->first()) {
            SyncChange::create([
                'school_id' => $school->id,
                'entity_type' => 'person',
                'entity_id' => (string) $students->first()->id,
                'operation' => 'created',
                'payload' => ['name' => $students->first()->name],
                'created_at' => now()->subHour(),
            ]);
        }

        if (AuditLog::withoutSchoolScope()->where('school_id', $school->id)->count() === 0) {
            AuditLog::create([
                'school_id' => $school->id,
                'user_id' => $adminUser->id,
                'event' => 'seeded_real_data',
                'auditable_type' => School::class,
                'auditable_id' => $school->id,
                'old_values' => null,
                'new_values' => ['students_count' => 100, 'subjects_count' => 15],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Artisan/Seeder',
                'created_at' => now(),
            ]);
        }
    }

    private function seedSecondarySchool(School $school2, string $passwordHash): void
    {
        app(CurrentSchool::class)->set($school2->id);
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school2->id);
        }

        $admin2 = User::firstOrCreate(
            ['email' => 'admin@smpn2sby.sch.id'],
            [
                'school_id' => $school2->id,
                'name' => 'Admin SMPN 2 Surabaya',
                'password' => $passwordHash,
                'role' => RoleEnum::SchoolAdmin->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if (! $admin2->hasRole(RoleEnum::SchoolAdmin->value)) {
            $admin2->assignRole(RoleEnum::SchoolAdmin->value);
        }

        $year2 = AcademicYear::firstOrCreate(
            ['school_id' => $school2->id, 'name' => '2026/2027'],
            ['start_date' => '2026-07-15', 'end_date' => '2027-06-20', 'is_active' => true]
        );
        $grade7 = Grade::firstOrCreate(['school_id' => $school2->id, 'level' => 7], ['name' => 'Kelas 7']);
        $class7A = ClassGroup::firstOrCreate(
            ['school_id' => $school2->id, 'academic_year_id' => $year2->id, 'name' => '7-A'],
            ['grade_id' => $grade7->id]
        );

        $teacher2 = Person::firstOrCreate(
            ['school_id' => $school2->id, 'identifier_number' => 'NIP-SMPN2-001'],
            ['type' => 'teacher', 'name' => 'Drs. Suhartono SMPN 2', 'gender' => 'male', 'email' => 'guru.smpn2@school.sch.id', 'status' => 'active']
        );
        $teacher2->ensureUserAccount(RoleEnum::HomeroomTeacher->value, 'password123');
        $this->ensureNameRfidCard($school2, $teacher2, 'RFID-SMPN2-TCH-001', IdentifierStatus::Active, CardChannel::Admin, $admin2);
        if ($class7A->homeroom_teacher_id === null) {
            $class7A->update(['homeroom_teacher_id' => $teacher2->id]);
        }

        $device2 = Device::firstOrCreate(
            ['school_id' => $school2->id, 'device_uuid' => 'KIOSK-SMPN2-01'],
            [
                'name' => 'Gerbang Utama SMPN 2',
                'location' => 'Main Gate',
                'type' => 'kiosk',
                'status' => 'online',
                'last_heartbeat_at' => now(),
                'client_version' => '1.2.0-pwa',
            ]
        );

        $today = CarbonImmutable::now($school2->timezone);
        for ($i = 1; $i <= 5; $i++) {
            $student = Person::firstOrCreate(
                ['school_id' => $school2->id, 'identifier_number' => "NIS-SMPN2-00{$i}"],
                [
                    'class_group_id' => $class7A->id,
                    'type' => 'student',
                    'name' => "Siswa SMPN Dua {$i}",
                    'gender' => $i % 2 === 0 ? 'female' : 'male',
                    'status' => 'active',
                ]
            );
            $this->ensureNameRfidCard($school2, $student, "RFID-SMPN2-STD-00{$i}", IdentifierStatus::Active, CardChannel::Admin, $admin2);

            $guardian = Guardian::firstOrCreate(
                ['school_id' => $school2->id, 'phone' => "08190000000{$i}"],
                [
                    'name' => "Wali SMPN Dua {$i}",
                    'relationship' => 'father',
                    'email' => "wali.smpn2.{$i}@parent.test",
                ]
            );
            $guardian->persons()->syncWithoutDetaching([$student->id => ['is_primary' => true]]);

            $existingDay2 = AttendanceDay::withoutSchoolScope()
                ->where('school_id', $school2->id)
                ->where('person_id', $student->id)
                ->whereDate('date', $today->toDateString())
                ->exists();

            if (! $existingDay2) {
                AttendanceDay::create([
                    'school_id' => $school2->id,
                    'person_id' => $student->id,
                    'date' => $today->toDateString(),
                    'academic_year_id' => $year2->id,
                    'status' => $i === 5 ? 'late' : 'present',
                    'in_time' => $i === 5 ? $today->setTime(7, 12) : $today->setTime(6, 45),
                    'late_minutes' => $i === 5 ? 12 : 0,
                ]);
            }
        }

        if (Anomaly::withoutSchoolScope()->where('school_id', $school2->id)->count() === 0) {
            Anomaly::create([
                'school_id' => $school2->id,
                'device_id' => $device2->id,
                'type' => 'clock_drift',
                'severity' => 'medium',
                'status' => 'pending',
                'details' => ['drift_seconds' => 145],
            ]);
        }
    }

    private function ensureNameRfidCard(
        School $school,
        Person $person,
        string $cardNumber,
        IdentifierStatus $status,
        CardChannel $channel,
        User $actor,
        ?string $reason = null,
        ?int $batchId = null
    ): Identifier {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($person->name)) ?? '');
        $hash = Identifier::hashCredential($person->name, $school->rfid_pepper);

        return Identifier::firstOrCreate(
            ['school_id' => $school->id, 'credential_hash' => $hash],
            [
                'person_id' => $person->id,
                'type' => 'rfid_card',
                'card_number' => $cardNumber,
                'raw_preview' => strlen($normalized) >= 4 ? '****'.substr($normalized, -4) : '****',
                'status' => $status->value,
                'status_reason' => $reason,
                'status_changed_at' => $reason ? now()->subDays(5) : null,
                'status_changed_by' => $reason ? $actor->id : null,
                'assigned_at' => now()->subDays(30),
                'assigned_by' => $actor->id,
                'registration_channel' => $channel->value,
                'batch_id' => $batchId,
            ]
        );
    }

    private function ensureHistory(
        School $school,
        Identifier $identifier,
        string $fromStatus,
        string $toStatus,
        string $reason,
        User $actor
    ): void {
        IdentifierStatusHistory::firstOrCreate(
            [
                'school_id' => $school->id,
                'identifier_id' => $identifier->id,
                'to_status' => $toStatus,
            ],
            [
                'from_status' => $fromStatus,
                'reason' => $reason,
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'channel' => CardChannel::Admin->value,
                'created_at' => now()->subDays(5),
            ]
        );
    }
}
