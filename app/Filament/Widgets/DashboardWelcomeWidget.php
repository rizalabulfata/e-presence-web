<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\CardOwnerLookup;
use App\Filament\Pages\CardsReport;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\RapidEnrolment;
use App\Filament\Pages\SchoolSettings;
use App\Filament\Pages\StaffAttendanceReport;
use App\Filament\Pages\StudentAttendanceReport;
use App\Filament\Pages\UnassignedCardsQueue;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Filament\Resources\CardReports\CardReportResource;
use App\Filament\Resources\ClassGroups\ClassGroupResource;
use App\Filament\Resources\Schools\SchoolResource;
use App\Filament\Resources\Students\StudentResource;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class DashboardWelcomeWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.dashboard-welcome-widget';

    public ?int $selectedSchoolId = null;

    public function mount(): void
    {
        $user = auth()->user();
        if ($user instanceof User && $user->isSuperAdmin()) {
            $this->selectedSchoolId = app(CurrentSchool::class)->get();
        }
    }

    public function updatedSelectedSchoolId(mixed $value): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->isSuperAdmin()) {
            return;
        }

        $schoolId = (int) $value;
        $school = School::query()->find($schoolId);
        if (! $school) {
            return;
        }

        session(['current_school_id' => $school->id]);
        app(CurrentSchool::class)->set($school->id);

        Notification::make()
            ->success()
            ->title(__('dashboard.context.school_switched', ['school' => $school->name]))
            ->send();

        $this->redirect(Dashboard::getUrl());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $metrics = app(DashboardMetricsService::class);
        $role = $metrics->primaryRole($user);
        $now = $metrics->resolveToday($user);
        $context = $metrics->getWelcomeContext($user);

        $greetingKey = match (true) {
            $now->hour < 12 => 'dashboard.greetings.morning',
            $now->hour < 17 => 'dashboard.greetings.afternoon',
            default => 'dashboard.greetings.evening',
        };

        $schools = $user->isSuperAdmin()
            ? School::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        return [
            'user' => $user,
            'role' => $role,
            'roleColor' => $this->roleBadgeColor($role),
            'greeting' => __($greetingKey, ['name' => $user->name]),
            'formattedDate' => $now->translatedFormat('l, d F Y'),
            'context' => $context,
            'isMultiSchoolAggregate' => $metrics->isMultiSchoolAggregate($user),
            'isTeacherScoped' => $metrics->isTeacherScoped($user),
            'schools' => $schools,
            'quickActions' => $this->buildQuickActions($user, $role, $context['primary_subject_code']),
        ];
    }

    private function roleBadgeColor(RoleEnum $role): string
    {
        return match ($role) {
            RoleEnum::SuperAdmin => 'danger',
            RoleEnum::Foundation => 'info',
            RoleEnum::SchoolAdmin => 'primary',
            RoleEnum::Staff => 'warning',
            RoleEnum::HomeroomTeacher => 'success',
            RoleEnum::Guardian => 'gray',
        };
    }

    /**
     * Build strictly role- and permission-compliant quick actions.
     *
     * @return Collection<int, array{label: string, url: string, icon: string, color: string}>
     */
    private function buildQuickActions(User $user, RoleEnum $role, ?string $primarySubjectCode): Collection
    {
        $candidates = match ($role) {
            RoleEnum::SuperAdmin => [
                [
                    'allowed' => SchoolResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.schools'),
                    'url' => SchoolResource::getUrl('index'),
                    'icon' => 'heroicon-o-building-library',
                    'color' => 'primary',
                ],
                [
                    'allowed' => SchoolSettings::canAccess(),
                    'label' => __('dashboard.quick_actions.school_settings'),
                    'url' => SchoolSettings::getUrl(),
                    'icon' => 'heroicon-o-cog-6-tooth',
                    'color' => 'gray',
                ],
                [
                    'allowed' => StudentAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.student_report'),
                    'url' => StudentAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-academic-cap',
                    'color' => 'gray',
                ],
                [
                    'allowed' => UserResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.users'),
                    'url' => UserResource::getUrl('index'),
                    'icon' => 'heroicon-o-users',
                    'color' => 'gray',
                ],
            ],
            RoleEnum::Foundation => [
                [
                    'allowed' => StudentAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.student_report'),
                    'url' => StudentAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-academic-cap',
                    'color' => 'primary',
                ],
                [
                    'allowed' => StaffAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.staff_report'),
                    'url' => StaffAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-briefcase',
                    'color' => 'gray',
                ],
                [
                    'allowed' => AnomalyResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.anomalies'),
                    'url' => AnomalyResource::getUrl('index'),
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'color' => 'gray',
                ],
                [
                    'allowed' => CardsReport::canAccess(),
                    'label' => __('dashboard.quick_actions.cards_report'),
                    'url' => CardsReport::getUrl(),
                    'icon' => 'heroicon-o-credit-card',
                    'color' => 'gray',
                ],
            ],
            RoleEnum::SchoolAdmin => [
                [
                    'allowed' => StudentAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.student_report'),
                    'url' => StudentAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-academic-cap',
                    'color' => 'primary',
                ],
                [
                    'allowed' => StaffAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.staff_report'),
                    'url' => StaffAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-briefcase',
                    'color' => 'gray',
                ],
                [
                    'allowed' => RapidEnrolment::canAccess(),
                    'label' => __('dashboard.quick_actions.rapid_enrolment'),
                    'url' => RapidEnrolment::getUrl(),
                    'icon' => 'heroicon-o-identification',
                    'color' => 'gray',
                ],
                [
                    'allowed' => AnnouncementResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.announcements'),
                    'url' => AnnouncementResource::getUrl('index'),
                    'icon' => 'heroicon-o-megaphone',
                    'color' => 'gray',
                ],
                [
                    'allowed' => SchoolSettings::canAccess(),
                    'label' => __('dashboard.quick_actions.school_settings'),
                    'url' => SchoolSettings::getUrl(),
                    'icon' => 'heroicon-o-cog-6-tooth',
                    'color' => 'gray',
                ],
            ],
            RoleEnum::Staff => [
                [
                    'allowed' => RapidEnrolment::canAccess(),
                    'label' => __('dashboard.quick_actions.rapid_enrolment'),
                    'url' => RapidEnrolment::getUrl(),
                    'icon' => 'heroicon-o-identification',
                    'color' => 'primary',
                ],
                [
                    'allowed' => UnassignedCardsQueue::canAccess(),
                    'label' => __('dashboard.quick_actions.unassigned_cards'),
                    'url' => UnassignedCardsQueue::getUrl(),
                    'icon' => 'heroicon-o-queue-list',
                    'color' => 'gray',
                ],
                [
                    'allowed' => CardOwnerLookup::canAccess(),
                    'label' => __('dashboard.quick_actions.card_lookup'),
                    'url' => CardOwnerLookup::getUrl(),
                    'icon' => 'heroicon-o-magnifying-glass',
                    'color' => 'gray',
                ],
                [
                    'allowed' => CardReportResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.card_reports'),
                    'url' => CardReportResource::getUrl('index'),
                    'icon' => 'heroicon-o-shield-exclamation',
                    'color' => 'gray',
                ],
                [
                    'allowed' => StudentAttendanceReport::canAccess(),
                    'label' => __('dashboard.quick_actions.student_report'),
                    'url' => StudentAttendanceReport::getUrl(),
                    'icon' => 'heroicon-o-academic-cap',
                    'color' => 'gray',
                ],
            ],
            RoleEnum::HomeroomTeacher => [
                [
                    'allowed' => TimetableSessionResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.timetable'),
                    'url' => TimetableSessionResource::getUrl('index'),
                    'icon' => 'heroicon-o-calendar-days',
                    'color' => 'primary',
                ],
                [
                    'allowed' => StudentResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.my_students'),
                    'url' => StudentResource::getUrl('index'),
                    'icon' => 'heroicon-o-user-group',
                    'color' => 'gray',
                ],
                [
                    'allowed' => ClassGroupResource::canViewAny(),
                    'label' => __('dashboard.quick_actions.my_classes'),
                    'url' => ClassGroupResource::getUrl('index'),
                    'icon' => 'heroicon-o-rectangle-group',
                    'color' => 'gray',
                ],
                [
                    'allowed' => $primarySubjectCode !== null,
                    'label' => __('dashboard.quick_actions.open_scanner'),
                    'url' => $primarySubjectCode !== null ? url("/scan/{$primarySubjectCode}") : '#',
                    'icon' => 'heroicon-o-qr-code',
                    'color' => 'gray',
                ],
            ],
            RoleEnum::Guardian => [],
        };

        return collect($candidates)
            ->filter(fn (array $item): bool => (bool) $item['allowed'])
            ->map(fn (array $item): array => [
                'label' => is_string($item['label']) ? $item['label'] : '',
                'url' => $item['url'],
                'icon' => $item['icon'],
                'color' => $item['color'],
            ])
            ->values();
    }
}
