<?php

namespace App\Domain\Tenancy\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string $timezone
 * @property string $locale
 * @property string|null $rfid_pepper
 * @property array<string, mixed>|null $settings
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class School extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the configured RFID reader profile for this school (standard_hex, reverse_hex, decimal_10).
     */
    public function getReaderProfile(): string
    {
        return $this->settings['reader_profile'] ?? 'standard_hex';
    }

    /**
     * Set the RFID reader profile for this school.
     */
    public function setReaderProfile(string $profile): void
    {
        $settings = $this->settings ?? [];
        $settings['reader_profile'] = $profile;
        $this->settings = $settings;
    }

    /**
     * Get the configured scanner theme for this school ('playful', 'modern_dark', or 'retro').
     */
    public function getScannerTheme(): string
    {
        return $this->settings['scanner_theme'] ?? 'playful';
    }

    /**
     * Set the scanner theme for this school.
     */
    public function setScannerTheme(string $theme): void
    {
        $settings = $this->settings ?? [];
        $settings['scanner_theme'] = $theme;
        $this->settings = $settings;
    }
}
