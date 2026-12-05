<?php

/**
 * Defaults used by the login-theme Blade views when a stored option is missing.
 * The LoginThemeOptions DTO should merge over these (see tasks file, P1-06..P1-10).
 */
return [

    'themes' => ['classic', 'retro', 'animated', 'modern'],

    'defaults' => [
        // general (all themes except classic)
        'title' => env('APP_NAME', 'School E-Presence'),
        'tagline' => null,            // null → translated default
        'logo_path' => null,            // public disk path
        'accent_color' => '#b8924a',       // modern accent (brass)
        'show_footer' => true,
        'footer_text' => null,
        'caps_hint' => true,

        // retro
        'paper_tone' => 'manila',        // manila | sepia | gray
        'grain_intensity' => 35,              // 0..100
        'show_stamp' => true,
        'stamp_text' => 'HADIR',         // max 12 chars

        // animated
        'animation_enabled' => true,
        'animation_style' => 'aurora',     // aurora | signal | particles
        'animation_speed' => 'normal',     // slow | normal | fast
        'color_a' => '#14b8a6',
        'color_b' => '#7c6cf6',

        // modern
        'layout' => 'split', // split | centered
        'background_image_path' => null,    // public disk path
        'overlay_opacity' => 72,      // 0..100
        'glass_effect' => true,
        'show_feature_highlights' => true,
    ],
];
