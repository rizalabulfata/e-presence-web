<?php

namespace Database\Seeders;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Semester;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Primary Default School (P1-TEN-01)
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
                    'grace_period_minutes' => 5,
                ],
                'is_active' => true,
            ]
        );

        // 2. Roles, Permissions & Initial System Users
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(LoginAppearanceSeeder::class);

        $teacher = Person::where('school_id', $school->id)->where('type', 'teacher')->first();

        // 3. Academic Structure (P1-DB-01)
        $academicYear = AcademicYear::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027'],
            [
                'start_date' => '2026-07-15',
                'end_date' => '2027-06-20',
                'is_active' => true,
            ]
        );

        Semester::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'order' => 1],
            [
                'name' => 'Semester Ganjil',
                'start_date' => '2026-07-15',
                'end_date' => '2026-12-20',
                'is_active' => true,
            ]
        );

        $grade7 = Grade::firstOrCreate(
            ['school_id' => $school->id, 'level' => 7],
            ['name' => 'Kelas 7']
        );

        $class7A = ClassGroup::firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'name' => '7-A'],
            [
                'grade_id' => $grade7->id,
                'homeroom_teacher_id' => $teacher?->id,
            ]
        );
        if ($class7A->homeroom_teacher_id === null && $teacher) {
            $class7A->update(['homeroom_teacher_id' => $teacher->id]);
        }

        // 4. Schedules (P1-DB-09)
        for ($day = 1; $day <= 5; $day++) {
            Schedule::firstOrCreate(
                ['school_id' => $school->id, 'day_of_week' => $day, 'grade_id' => null],
                [
                    'name' => 'Jadwal Reguler',
                    'checkin_start' => '06:00:00',
                    'checkin_cutoff' => '07:00:00',
                    'checkin_end' => '08:00:00',
                    'checkout_start' => $day === 5 ? '11:30:00' : '14:00:00',
                    'checkout_end' => '17:00:00',
                    'is_active' => true,
                ]
            );
        }

        // 5. Devices (P1-DB-05)
        $kiosk = Device::firstOrCreate(
            ['school_id' => $school->id, 'device_uuid' => 'KIOSK-GATE-01'],
            [
                'name' => 'Gerbang Utama (Kiosk 1)',
                'location' => 'Main Gate Entrance',
                'type' => 'kiosk',
                'status' => 'online',
                'last_heartbeat_at' => now(),
                'client_version' => '1.0.0-pwa',
            ]
        );

        // 6. Persons (Students & Teachers) (P1-DB-02)
        $student = Person::firstOrCreate(
            ['school_id' => $school->id, 'identifier_number' => 'NIS-2026001'],
            [
                'class_group_id' => $class7A->id,
                'type' => 'student',
                'name' => 'Ahmad Fatih Pratama',
                'gender' => 'male',
                'status' => 'active',
            ]
        );

        $student2 = Person::firstOrCreate(
            ['school_id' => $school->id, 'identifier_number' => 'NIS-2026002'],
            [
                'class_group_id' => $class7A->id,
                'type' => 'student',
                'name' => 'Siti Aisyah Azzahra',
                'gender' => 'female',
                'status' => 'active',
            ]
        );

        // 7. RFID Identifiers (P1-DB-04)
        $rawUid1 = 'A1B2C3D4';
        $credHash1 = Identifier::hashCredential($rawUid1, $school->rfid_pepper);
        Identifier::firstOrCreate(
            ['school_id' => $school->id, 'credential_hash' => $credHash1],
            [
                'person_id' => $student->id,
                'type' => 'rfid_card',
                'raw_preview' => '****C3D4',
                'status' => 'active',
                'assigned_at' => now(),
            ]
        );

        $rawUid2 = 'E5F6A7B8';
        $credHash2 = Identifier::hashCredential($rawUid2, $school->rfid_pepper);
        Identifier::firstOrCreate(
            ['school_id' => $school->id, 'credential_hash' => $credHash2],
            [
                'person_id' => $student2->id,
                'type' => 'rfid_card',
                'raw_preview' => '****A7B8',
                'status' => 'active',
                'assigned_at' => now(),
            ]
        );

        // 8. Guardians (P1-DB-03)
        $guardian = Guardian::firstOrCreate(
            ['school_id' => $school->id, 'phone' => '081234567890'],
            [
                'name' => 'Bambang Pratama',
                'relationship' => 'father',
                'email' => 'bambang@example.com',
                'address' => 'Jl. Ketintang Baru No. 12, Surabaya',
            ]
        );

        $guardian->persons()->syncWithoutDetaching([
            $student->id => ['is_primary' => true],
        ]);

        // 9. Demo Attendance Event & Daily Log (P1-DB-06, P1-DB-07)
        $event = AttendanceEvent::firstOrCreate(
            ['school_id' => $school->id, 'client_event_id' => '00000000-0000-0000-0000-000000000001'],
            [
                'device_id' => $kiosk->id,
                'person_id' => $student->id,
                'credential_hash' => $credHash1,
                'scanned_at' => now()->setTime(6, 45, 0),
                'received_at' => now()->setTime(6, 45, 1),
                'status' => 'accepted',
                'source' => 'kiosk',
            ]
        );

        AttendanceDay::firstOrCreate(
            ['school_id' => $school->id, 'person_id' => $student->id, 'date' => now()->toDateString()],
            [
                'academic_year_id' => $academicYear->id,
                'status' => 'present',
                'first_in_event_id' => $event->id,
                'in_time' => $event->scanned_at,
                'late_minutes' => 0,
            ]
        );
    }
}
