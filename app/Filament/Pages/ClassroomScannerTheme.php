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
        return 'Tema Scanner Kelas';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Tema Scanner Kelas / Mapel';

    public function getSubheading(): ?string
    {
        return 'Pilih tampilan antarmuka (UI theme) untuk terminal presensi kelas dan mata pelajaran (/scan/{kode-mapel}).';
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
                'title' => 'Playful & Cheerful (Neo-Brutalism)',
                'subtitle' => 'Desain Kartun Interaktif dengan Maskot Ceria',
                'badge' => 'Rekomendasi Kelas SD & SMP',
                'icon' => '🐱',
                'description' => 'Desain ceria dan ramah siswa dengan bingkai tebal neo-brutalism, warna-warna kontras (cream, sun, mint), ikon maskot kucing interaktif, dan tombol presensi kelas yang responsif.',
                'tags' => ['Neo-Brutalism', 'Maskot Ceria', 'Audio Chime Interaktif', 'Ramah Murid'],
            ],
            'modern_dark' => [
                'title' => 'Modern Dark Terminal',
                'subtitle' => 'Minimalist Slate & Neon Glow Focus',
                'badge' => 'Rekomendasi Kelas SMA & Lab',
                'icon' => '⚡',
                'description' => 'Tampilan gelap elegan berlatar Slate-950 dengan aksen glow hijau neon, tipografi monospaced, dan feed kehadiran kelas yang bersih dan futuristik.',
                'tags' => ['Slate-950 Dark', 'Anti-Silau Proyektor', 'Aksen Neon Glow', 'Futuristik'],
            ],
            'retro' => [
                'title' => 'Retro Vintage Terminal',
                'subtitle' => 'Aged Paper, Rubber Stamp & Typewriter',
                'badge' => 'Nuansa Klasik Hangat',
                'icon' => '📻',
                'description' => 'Tampilan retro vintage bernuansa kertas tua (aged paper), tipografi mesin ketik (typewriter monospace), tombol bakelite, dan stempel cap kehadiran kelas.',
                'tags' => ['Aged Paper Texture', 'Typewriter Font', 'Rubber Stamp Status', 'Bakelite Buttons'],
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
            ->title('Tema Scanner Kelas Berhasil Diperbarui')
            ->body("Tema '{$this->getThemeTitle($this->selectedTheme)}' telah aktif untuk presensi kelas dan mata pelajaran.")
            ->success()
            ->send();
    }

    public function getThemeTitle(string $theme): string
    {
        return match ($theme) {
            'modern_dark' => 'Modern Dark (Minimalist Slate)',
            'retro' => 'Retro Vintage (Aged Paper & Typewriter)',
            default => 'Playful & Cheerful (Neo-Brutalism)',
        };
    }

    protected function getHeaderActions(): array
    {
        $subject = Subject::where('is_active', true)->first();
        $targetUrl = $subject ? url("/scan/{$subject->unique_code}") : route('filament.admin.resources.timetable-sessions.index');

        return [
            Action::make('openClassroomScan')
                ->label('Buka Presensi Kelas')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('primary')
                ->url($targetUrl)
                ->openUrlInNewTab(),
        ];
    }
}
