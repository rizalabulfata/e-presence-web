<?php

namespace App\Filament\Pages;

use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ClassroomScannerTheme extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function getNavigationLabel(): string
    {
        return __('scanner.classroom.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    protected static ?int $navigationSort = 3;

    public function getTitle(): string
    {
        return __('scanner.classroom.title');
    }

    public function getSubheading(): ?string
    {
        return __('scanner.classroom.subheading');
    }

    protected string $view = 'filament.pages.classroom-scanner-theme';

    public string $selectedTheme = 'playful';

    public int $activeSlide = 0;

    public function mount(): void
    {
        $school = app(CurrentSchool::class)->school();
        $this->selectedTheme = $school?->getClassroomScannerTheme() ?? 'playful';
        $this->activeSlide = 0;
    }

    public function selectTheme(string $theme): void
    {
        if (in_array($theme, ['playful', 'modern_dark', 'retro'], true)) {
            $this->selectedTheme = $theme;
            $this->activeSlide = 0;
        }
    }

    public function nextSlide(): void
    {
        $total = count($this->getCurrentScreenshots());
        if ($total > 0) {
            $this->activeSlide = ($this->activeSlide + 1) % $total;
        }
    }

    public function prevSlide(): void
    {
        $total = count($this->getCurrentScreenshots());
        if ($total > 0) {
            $this->activeSlide = ($this->activeSlide - 1 + $total) % $total;
        }
    }

    public function goToSlide(int $index): void
    {
        $total = count($this->getCurrentScreenshots());
        if ($index >= 0 && $index < $total) {
            $this->activeSlide = $index;
        }
    }

    /**
     * @return array<int, array{filename: string, url: string, path: string}>
     */
    public function getCurrentScreenshots(): array
    {
        return $this->getThemeScreenshots($this->selectedTheme);
    }

    /**
     * Auto-detect screenshots for a given theme.
     *
     * @return array<int, array{filename: string, url: string, path: string}>
     */
    public function getThemeScreenshots(string $theme): array
    {
        $extensions = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        $files = [];

        $themeDir = public_path("ss/{$theme}");
        if (is_dir($themeDir)) {
            $scanned = scandir($themeDir) ?: [];
            foreach ($scanned as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                if (in_array($ext, $extensions, true)) {
                    $files[] = [
                        'filename' => $item,
                        'url' => asset("ss/{$theme}/{$item}"),
                        'path' => "public/ss/{$theme}/{$item}",
                    ];
                }
            }
        }

        if (empty($files) && is_dir(public_path('ss'))) {
            $scanned = scandir(public_path('ss')) ?: [];
            foreach ($scanned as $item) {
                if (str_starts_with($item, $theme.'_') || str_starts_with($item, $theme.'-')) {
                    $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                    if (in_array($ext, $extensions, true)) {
                        $files[] = [
                            'filename' => $item,
                            'url' => asset("ss/{$item}"),
                            'path' => "public/ss/{$item}",
                        ];
                    }
                }
            }
        }

        usort($files, fn ($a, $b) => strnatcasecmp($a['filename'], $b['filename']));

        return $files;
    }

    /**
     * @return array<string, array{title: string, subtitle: string, badge: string, icon: string, description: string, tags: array<string>}>
     */
    public function getThemeDefinitions(): array
    {
        return [
            'playful' => [
                'title' => __('scanner.classroom.themes.playful.label'),
                'subtitle' => __('scanner.classroom.themes.playful.subtitle'),
                'badge' => __('scanner.classroom.themes.playful.badge'),
                'icon' => 'heroicon-o-face-smile',
                'description' => __('scanner.classroom.themes.playful.description'),
                'tags' => (array) __('scanner.classroom.themes.playful.features'),
            ],
            'modern_dark' => [
                'title' => __('scanner.classroom.themes.modern_dark.label'),
                'subtitle' => __('scanner.classroom.themes.modern_dark.subtitle'),
                'badge' => __('scanner.classroom.themes.modern_dark.badge'),
                'icon' => 'heroicon-o-moon',
                'description' => __('scanner.classroom.themes.modern_dark.description'),
                'tags' => (array) __('scanner.classroom.themes.modern_dark.features'),
            ],
            'retro' => [
                'title' => __('scanner.classroom.themes.retro.label'),
                'subtitle' => __('scanner.classroom.themes.retro.subtitle'),
                'badge' => __('scanner.classroom.themes.retro.badge'),
                'icon' => 'heroicon-o-radio',
                'description' => __('scanner.classroom.themes.retro.description'),
                'tags' => (array) __('scanner.classroom.themes.retro.features'),
            ],
        ];
    }

    public function isThemePersisted(): bool
    {
        $school = app(CurrentSchool::class)->school();

        return ($school?->getClassroomScannerTheme() ?? 'playful') === $this->selectedTheme;
    }

    public function save(): void
    {
        $school = app(CurrentSchool::class)->school();

        if ($school) {
            $school->setClassroomScannerTheme($this->selectedTheme);
            $school->save();
        }

        Notification::make()
            ->title(__('scanner.classroom.saved_title'))
            ->body(__('scanner.classroom.saved_body', ['theme' => $this->getThemeTitle($this->selectedTheme)]))
            ->success()
            ->send();
    }

    public function getThemeTitle(string $theme): string
    {
        return match ($theme) {
            'modern_dark' => __('scanner.classroom.themes.modern_dark.label'),
            'retro' => __('scanner.classroom.themes.retro.label'),
            default => __('scanner.classroom.themes.playful.label'),
        };
    }

    protected function getHeaderActions(): array
    {
        $subject = Subject::where('is_active', true)->first();
        $targetUrl = $subject ? url("/scan/{$subject->unique_code}") : route('filament.admin.resources.timetable-sessions.index');

        return [
            Action::make('openClassroomScan')
                ->label(__('scanner.classroom.header_action'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('primary')
                ->url($targetUrl)
                ->openUrlInNewTab(),
        ];
    }
}
