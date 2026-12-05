<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Semester;
use App\Domain\Academic\Models\Subject;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Card\Models\CardBatch;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Exceptions\CannotDeleteRecordException;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\AcademicYears\Pages\EditAcademicYear;
use App\Filament\Resources\AcademicYears\RelationManagers\SemestersRelationManager;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->adminUser = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);
    $this->adminUser->assignRole('school_admin');
});

test('core models support soft deletes', function () {
    // 1. AcademicYear
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);
    $ay->delete();
    expect($ay->trashed())->toBeTrue()
        ->and(AcademicYear::count())->toBe(0)
        ->and(AcademicYear::withTrashed()->count())->toBe(1);

    // 2. Grade
    $grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);
    $grade->delete();
    expect($grade->trashed())->toBeTrue()
        ->and(Grade::count())->toBe(0)
        ->and(Grade::withTrashed()->count())->toBe(1);

    // 3. Subject
    $subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'MTK',
        'name' => 'Matematika',
    ]);
    $subject->delete();
    expect($subject->trashed())->toBeTrue()
        ->and(Subject::count())->toBe(0)
        ->and(Subject::withTrashed()->count())->toBe(1);

    // 4. Device
    $device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'device-uuid-1234',
        'name' => 'Kiosk 1',
    ]);
    $device->delete();
    expect($device->trashed())->toBeTrue()
        ->and(Device::count())->toBe(0)
        ->and(Device::withTrashed()->count())->toBe(1);

    // 5. Guardian
    $guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Bapak Ahmad',
        'phone' => '081234567890',
    ]);
    $guardian->delete();
    expect($guardian->trashed())->toBeTrue()
        ->and(Guardian::count())->toBe(0)
        ->and(Guardian::withTrashed()->count())->toBe(1);

    // 6. CardBatch
    $batch = CardBatch::create([
        'school_id' => $this->school->id,
        'name' => 'Batch-2026-01',
        'quantity' => 100,
    ]);
    $batch->delete();
    expect($batch->trashed())->toBeTrue()
        ->and(CardBatch::count())->toBe(0)
        ->and(CardBatch::withTrashed()->count())->toBe(1);

    // 7. Schedule
    $schedule = Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Pagi',
        'day_of_week' => 1,
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '14:00:00',
        'checkout_end' => '16:00:00',
    ]);
    $schedule->delete();
    expect($schedule->trashed())->toBeTrue()
        ->and(Schedule::count())->toBe(0)
        ->and(Schedule::withTrashed()->count())->toBe(1);

    // 8. Announcement
    $announcement = Announcement::create([
        'school_id' => $this->school->id,
        'title' => 'Libur Nasional',
        'content' => 'Besok libur.',
    ]);
    $announcement->delete();
    expect($announcement->trashed())->toBeTrue()
        ->and(Announcement::count())->toBe(0)
        ->and(Announcement::withTrashed()->count())->toBe(1);
});

test('unique checks allow re-using identifiers and codes after soft delete', function () {
    // Academic Year
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);
    $ay->delete();

    // Now re-creating with the same name succeeds because old one is soft-deleted
    $newAy = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);
    expect($newAy->id)->not->toBe($ay->id);

    // Person identifier_number
    $person = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NIS-999',
        'name' => 'Student A',
        'gender' => 'male',
    ]);
    $person->delete();

    $newPerson = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NIS-999',
        'name' => 'Student B',
        'gender' => 'female',
    ]);
    expect($newPerson->id)->not->toBe($person->id);

    // Subject code
    $subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'BIO',
        'name' => 'Biologi',
    ]);
    $subject->delete();

    $newSubject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'BIO',
        'name' => 'Biologi Baru',
    ]);
    expect($newSubject->id)->not->toBe($subject->id);
});

test('cannot delete academic year if it has active semesters', function () {
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    Semester::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $ay->id,
        'name' => 'Ganjil',
        'order' => 1,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-20',
        'is_active' => false,
    ]);

    expect(fn () => $ay->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus AcademicYear ini karena masih memiliki 1 data semester terkait.');

    expect(AcademicYear::count())->toBe(1);
});

test('cannot delete grade if it has active class groups', function () {
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    $grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 8',
        'level' => 8,
    ]);

    ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $ay->id,
        'grade_id' => $grade->id,
        'name' => '8-A',
    ]);

    expect(fn () => $grade->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus Grade ini karena masih memiliki 1 data rombongan belajar terkait.');

    expect(Grade::count())->toBe(1);
});

test('cannot delete class group if it has students', function () {
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    $grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 9',
        'level' => 9,
    ]);

    $classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $ay->id,
        'grade_id' => $grade->id,
        'name' => '9-A',
    ]);

    Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $classGroup->id,
        'identifier_number' => 'NIS-901',
        'name' => 'Siswa Kelas 9',
        'gender' => 'male',
        'type' => 'student',
    ]);

    expect(fn () => $classGroup->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus ClassGroup ini karena masih memiliki 1 data siswa terkait.');

    expect(ClassGroup::count())->toBe(1);
});

test('cannot delete person if they have attendance days', function () {
    $person = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NIS-888',
        'name' => 'Siswa Presensi',
        'gender' => 'female',
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $person->id,
        'date' => '2026-11-18',
        'status' => 'present',
    ]);

    expect(fn () => $person->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus Person ini karena masih memiliki 1 data riwayat presensi harian terkait.');

    expect(Person::whereKey($person->id)->exists())->toBeTrue();
});

test('cannot delete guardian if they have linked students', function () {
    $guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Wali Murid',
        'phone' => '089999999999',
    ]);

    $person = Person::create([
        'school_id' => $this->school->id,
        'identifier_number' => 'NIS-777',
        'name' => 'Anak Asuh',
        'gender' => 'male',
    ]);

    $guardian->persons()->attach($person->id, ['is_primary' => true]);

    expect(fn () => $guardian->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus Guardian ini karena masih memiliki 1 data siswa terkait terkait.');

    expect(Guardian::count())->toBe(1);
});

test('cannot delete active semester', function () {
    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    $semester = Semester::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $ay->id,
        'name' => 'Semester Aktif',
        'order' => 1,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-20',
        'is_active' => true,
    ]);

    expect(fn () => $semester->delete())
        ->toThrow(CannotDeleteRecordException::class, 'Tidak dapat menghapus semester yang sedang aktif.');

    expect(Semester::count())->toBe(1);
});

test('filament delete action is prevented and notifies user when record has active relations', function () {
    $this->actingAs($this->adminUser);

    $ay = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    $semester = Semester::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $ay->id,
        'name' => 'Semester Aktif',
        'order' => 1,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-20',
        'is_active' => true,
    ]);

    Livewire::test(SemestersRelationManager::class, [
        'ownerRecord' => $ay,
        'pageClass' => EditAcademicYear::class,
    ])
        ->callTableAction(DeleteAction::class, $semester)
        ->assertNotified('Gagal Menghapus Data');

    expect(Semester::count())->toBe(1);
});
