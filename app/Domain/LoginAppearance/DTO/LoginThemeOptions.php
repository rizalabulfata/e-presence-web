<?php

declare(strict_types=1);

namespace App\Domain\LoginAppearance\DTO;

class LoginThemeOptions
{
    public function __construct(
        // Common options
        public ?string $logo_path = null,
        public ?string $logo_dark_path = null,
        public ?string $title = null,
        public ?string $tagline = null,
        public string $accent_color = '#b8924a',
        public bool $show_remember_me = true,
        public bool $show_forgot_password = false,
        public bool $show_password_toggle = true,
        public bool $show_footer = true,
        public ?string $footer_text = null,
        public bool $caps_hint = true,

        // Retro-specific options
        public string $paper_tone = 'manila',
        public int $grain_intensity = 35,
        public bool $show_stamp = true,
        public string $stamp_text = 'HADIR',

        // Animated-specific options
        public string $animation_style = 'aurora',
        public string $animation_speed = 'normal',
        public bool $animation_enabled = true,
        public string $color_a = '#14b8a6',
        public string $color_b = '#7c6cf6',

        // Modern-specific options
        public string $layout = 'split',
        public ?string $background_image_path = null,
        public int $overlay_opacity = 72,
        public bool $glass_effect = true,
        public bool $show_feature_highlights = true,
    ) {
        $this->title = filled($this->title)
            ? $this->title
            : (app()->bound('config')
                ? (string) config('app.name', config('login-appearance.defaults.title', 'School E-Presence'))
                : 'School E-Presence');
    }

    /**
     * Create DTO merging input with defaults and filtering unknown keys.
     *
     * @param  array<string, mixed>|null  $data
     */
    public static function fromArray(?array $data = null): self
    {
        $defaults = new self;

        if (empty($data)) {
            return $defaults;
        }

        // Map legacy tone / style if passed
        $paperTone = $data['paper_tone'] ?? $defaults->paper_tone;
        if ($paperTone === 'cream') {
            $paperTone = 'manila';
        }
        if (! in_array($paperTone, ['manila', 'sepia', 'gray'], true)) {
            $paperTone = $defaults->paper_tone;
        }

        $animStyle = $data['animation_style'] ?? $defaults->animation_style;
        if ($animStyle === 'gradient') {
            $animStyle = 'aurora';
        } elseif ($animStyle === 'bubbles') {
            $animStyle = 'signal';
        }
        if (! in_array($animStyle, ['aurora', 'signal', 'particles'], true)) {
            $animStyle = $defaults->animation_style;
        }

        return new self(
            logo_path: isset($data['logo_path']) ? (string) $data['logo_path'] : $defaults->logo_path,
            logo_dark_path: isset($data['logo_dark_path']) ? (string) $data['logo_dark_path'] : $defaults->logo_dark_path,
            title: filled($data['title'] ?? null) ? (string) $data['title'] : $defaults->title,
            tagline: isset($data['tagline']) ? (string) $data['tagline'] : $defaults->tagline,
            accent_color: ! empty($data['accent_color']) ? (string) $data['accent_color'] : $defaults->accent_color,
            show_remember_me: isset($data['show_remember_me']) ? (bool) $data['show_remember_me'] : $defaults->show_remember_me,
            show_forgot_password: isset($data['show_forgot_password']) ? (bool) $data['show_forgot_password'] : $defaults->show_forgot_password,
            show_password_toggle: isset($data['show_password_toggle']) ? (bool) $data['show_password_toggle'] : $defaults->show_password_toggle,
            show_footer: isset($data['show_footer']) ? (bool) $data['show_footer'] : $defaults->show_footer,
            footer_text: isset($data['footer_text']) ? (string) $data['footer_text'] : $defaults->footer_text,
            caps_hint: isset($data['caps_hint']) ? (bool) $data['caps_hint'] : $defaults->caps_hint,

            paper_tone: (string) $paperTone,
            grain_intensity: isset($data['grain_intensity']) ? max(0, min(100, (int) $data['grain_intensity'])) : $defaults->grain_intensity,
            show_stamp: isset($data['show_stamp']) ? (bool) $data['show_stamp'] : $defaults->show_stamp,
            stamp_text: isset($data['stamp_text']) ? mb_strtoupper(mb_substr((string) $data['stamp_text'], 0, 12)) : $defaults->stamp_text,

            animation_style: (string) $animStyle,
            animation_speed: in_array($data['animation_speed'] ?? '', ['slow', 'normal', 'fast'], true) ? (string) $data['animation_speed'] : $defaults->animation_speed,
            animation_enabled: isset($data['animation_enabled']) ? (bool) $data['animation_enabled'] : $defaults->animation_enabled,
            color_a: ! empty($data['color_a']) ? (string) $data['color_a'] : $defaults->color_a,
            color_b: ! empty($data['color_b']) ? (string) $data['color_b'] : $defaults->color_b,

            layout: in_array($data['layout'] ?? '', ['split', 'centered'], true) ? (string) $data['layout'] : $defaults->layout,
            background_image_path: isset($data['background_image_path']) ? (string) $data['background_image_path'] : $defaults->background_image_path,
            overlay_opacity: isset($data['overlay_opacity']) ? max(0, min(100, (int) $data['overlay_opacity'])) : $defaults->overlay_opacity,
            glass_effect: isset($data['glass_effect']) ? (bool) $data['glass_effect'] : $defaults->glass_effect,
            show_feature_highlights: isset($data['show_feature_highlights']) ? (bool) $data['show_feature_highlights'] : $defaults->show_feature_highlights,
        );
    }

    /**
     * Convert to array for database persistence.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'logo_path' => $this->logo_path,
            'logo_dark_path' => $this->logo_dark_path,
            'title' => $this->title,
            'tagline' => $this->tagline,
            'accent_color' => $this->accent_color,
            'show_remember_me' => $this->show_remember_me,
            'show_forgot_password' => $this->show_forgot_password,
            'show_password_toggle' => $this->show_password_toggle,
            'show_footer' => $this->show_footer,
            'footer_text' => $this->footer_text,
            'caps_hint' => $this->caps_hint,

            'paper_tone' => $this->paper_tone,
            'grain_intensity' => $this->grain_intensity,
            'show_stamp' => $this->show_stamp,
            'stamp_text' => $this->stamp_text,

            'animation_style' => $this->animation_style,
            'animation_speed' => $this->animation_speed,
            'animation_enabled' => $this->animation_enabled,
            'color_a' => $this->color_a,
            'color_b' => $this->color_b,

            'layout' => $this->layout,
            'background_image_path' => $this->background_image_path,
            'overlay_opacity' => $this->overlay_opacity,
            'glass_effect' => $this->glass_effect,
            'show_feature_highlights' => $this->show_feature_highlights,
        ];
    }
}
