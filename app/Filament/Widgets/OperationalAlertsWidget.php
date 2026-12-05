<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Filament\Pages\CardsReport;
use App\Filament\Pages\UnassignedCardsQueue;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Filament\Resources\CardReports\CardReportResource;
use App\Models\User;
use Filament\Widgets\Widget;

class OperationalAlertsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 7;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.operational-alerts-widget';

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return ! app(DashboardMetricsService::class)->isTeacherScoped($user);
    }

    /**
     * @return int | string | array<string, int | null>
     */
    public function getColumnSpan(): int|string|array
    {
        $user = auth()->user();
        if ($user instanceof User && app(DashboardMetricsService::class)->isMultiSchoolAggregate($user)) {
            return 'full';
        }

        return [
            'default' => 1,
            'md' => 2,
            'xl' => 5,
        ];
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

        $service = app(DashboardMetricsService::class);
        $isMultiSchool = $service->isMultiSchoolAggregate($user);
        $health = $service->getOperationsHealth($user);

        $queues = [
            [
                'label' => __('dashboard.operations.open_anomalies'),
                'count' => $health['open_anomalies'],
                'color' => $health['open_anomalies'] > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-exclamation-triangle',
                'url' => AnomalyResource::canViewAny() ? AnomalyResource::getUrl('index') : null,
            ],
            [
                'label' => __('dashboard.operations.open_card_reports'),
                'count' => $health['open_card_reports'],
                'color' => $health['open_card_reports'] > 0 ? 'warning' : 'success',
                'icon' => 'heroicon-o-shield-exclamation',
                'url' => CardReportResource::canViewAny() ? CardReportResource::getUrl('index') : null,
            ],
            [
                'label' => __('dashboard.operations.unassigned_scans'),
                'count' => $health['unassigned_scans'],
                'color' => $health['unassigned_scans'] > 0 ? 'warning' : 'gray',
                'icon' => 'heroicon-o-credit-card',
                'url' => UnassignedCardsQueue::canAccess() ? UnassignedCardsQueue::getUrl() : null,
            ],
            [
                'label' => __('dashboard.operations.students_without_card'),
                'count' => $health['students_without_card'],
                'color' => $health['students_without_card'] > 0 ? 'info' : 'success',
                'icon' => 'heroicon-o-identification',
                'url' => CardsReport::canAccess() ? CardsReport::getUrl() : null,
            ],
            [
                'label' => __('dashboard.operations.pending_leaves'),
                'count' => $health['pending_leaves'],
                'color' => $health['pending_leaves'] > 0 ? 'warning' : 'gray',
                'icon' => 'heroicon-o-document-text',
                'url' => null,
            ],
        ];

        if (! $isMultiSchool && AnnouncementResource::canViewAny()) {
            $queues[] = [
                'label' => __('dashboard.operations.scheduled_announcements'),
                'count' => $health['scheduled_announcements'],
                'color' => $health['scheduled_announcements'] > 0 ? 'info' : 'gray',
                'icon' => 'heroicon-o-megaphone',
                'url' => AnnouncementResource::getUrl('index'),
            ];
        }

        return [
            'heading' => $isMultiSchool
                ? __('dashboard.operations.heading_foundation')
                : __('dashboard.operations.heading'),
            'queues' => $queues,
            'devices' => $health['devices'],
        ];
    }
}
