<?php

namespace App\Filament\Pages;

use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ScannerTheme extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    public static function getNavigationLabel(): string
    {
        return 'Tema Scanner';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.settings');
    }

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Tema Scanner Presensi';

    public function getSubheading(): ?string
    {
        return 'Pilih tampilan antarmuka (UI theme) untuk terminal kiosk /scan dengan galeri screenshot resolusi tinggi.';
    }

    protected string $view = 'filament.pages.scanner-theme';

    public string $selectedTheme = 'playful';

    public int $activeSlide = 0;

    public function mount(): void
    {
        $school = app(CurrentSchool::class)->school();
        $this->selectedTheme = $school?->getScannerTheme() ?? 'playful';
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
     * Automatically scans public/ss/{theme}/ (e.g. 1.png, 2.png, 3.png...)
     * or prefixed files in public/ss/{theme}_*.
     *
     * @return array<int, array{filename: string, url: string, path: string}>
     */
    public function getThemeScreenshots(string $theme): array
    {
        $extensions = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        $files = [];

        // 1. Check folder public/ss/{theme}/ (e.g. public/ss/retro/1.webp)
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

        // 2. Fallback: check prefixed files in public/ss/ (e.g. public/ss/retro_1.png)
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

        // Natural sort by filename (so 1.png, 2.png, 10.png are in natural numerical order)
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
                'title' => 'Playful & Cheerful',
                'subtitle' => 'Neo-Brutalism dengan Maskot Interaktif',
                'badge' => 'Rekomendasi SD & SMP',
                'icon' => '🐱',
                'description' => 'Desain ramah anak dengan palet warna ceria (cream, sun, mint), animasi ekspresi maskot kucing interaktif, balon sapaan audio, dan kontras tinggi bergaya neo-brutalism.',
                'tags' => ['Maskot Dinamis', 'Audio Synthesizer', 'Border Tebal Neo-Brutalism', 'Ramah Siswa'],
            ],
            'modern_dark' => [
                'title' => 'Modern Dark Terminal',
                'subtitle' => 'Minimalist Slate Kiosk & Card Feed',
                'badge' => 'Rekomendasi SMA, SMK & Staf',
                'icon' => '⚡',
                'description' => 'Antarmuka modern bergaya terminal futuristik dengan latar Slate-950, aksen glowing neon, tipografi monospaced, dan feed kartu presensi yang ringkas.',
                'tags' => ['Dark Mode Slate-950', 'Hemat Daya & Anti-Silau', 'Card Feed Monospace', 'Elegan & Profesional'],
            ],
            'retro' => [
                'title' => 'Retro Vintage Terminal',
                'subtitle' => 'Aged Paper, Bakelite Push Buttons & Rubber Stamp',
                'badge' => 'Nuansa Hangat & Klasik',
                'icon' => '📻',
                'description' => 'Antarmuka bernuansa vintage klasik dengan tekstur aged paper, tombol bakelite analog, jam split-flap, stempel karet hasil presensi, dan maskot robot RoboAbsen.',
                'tags' => ['Aged Paper & Grain', 'RoboAbsen Mascot', 'Split-Flap Clock', 'Rubber Stamp Effect', 'Bakelite Buttons'],
            ],
        ];
    }

    public function isThemePersisted(): bool
    {
        $school = app(CurrentSchool::class)->school();

        return ($school?->getScannerTheme() ?? 'playful') === $this->selectedTheme;
    }

    public function save(): void
    {
        $school = app(CurrentSchool::class)->school();

        if ($school) {
            $school->setScannerTheme($this->selectedTheme);
            $school->save();
        }

        Notification::make()
            ->title('Tema Scanner Berhasil Diperbarui')
            ->body("Tema '{$this->getThemeTitle($this->selectedTheme)}' telah aktif untuk terminal presensi.")
            ->success()
            ->send();
    }

    public function getThemeTitle(string $theme): string
    {
        return match ($theme) {
            'modern_dark' => 'Modern Dark (Minimalist Slate)',
            'retro' => 'Retro Vintage (Aged Paper & RoboAbsen)',
            default => 'Playful & Cheerful (Neo-Brutalism)',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openScanner')
                ->label('Buka Kiosk Scanner')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url('/scan')
                ->openUrlInNewTab(),
        ];
    }
}
