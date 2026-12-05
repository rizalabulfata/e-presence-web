<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Index & Login Appearance',
    'title' => 'Index & Login Appearance Settings',
    'subheading' => 'Choose a visual style, layout, and appearance configuration for the index landing and login pages.',

    'themes' => [
        'classic' => [
            'label' => 'Classic (Default)',
            'description' => 'Clean, reliable stock Filament interface with zero heavy customization.',
        ],
        'retro' => [
            'label' => 'Retro Vintage',
            'description' => 'Warm vintage paper tones, classic typewriter styling, and gate pass stamp.',
        ],
        'animated' => [
            'label' => 'Living Animated',
            'description' => 'Fluid animated gradient background with dynamic micro-interactions.',
        ],
        'modern' => [
            'label' => 'Modern Classy',
            'description' => 'Clean split or centered card layout with translucent backdrop and school branding.',
        ],
    ],

    'sections' => [
        'theme_selection' => 'Select Login Design Style',
        'theme_selection_subtitle' => 'Choose a visual style for the landing and sign-in pages.',
        'general' => 'Identity & General Information',
        'behavior' => 'Form Behavior & Controls',
        'retro_options' => 'Retro Vintage Options',
        'animated_options' => 'Living Animated Options',
        'modern_options' => 'Modern Classy Options',
        'preview' => 'Live Preview',
    ],

    'fields' => [
        'title' => 'Login Title',
        'tagline' => 'Tagline / Subheading',
        'accent_color' => 'Primary Accent Color',
        'show_remember_me' => 'Show "Remember Me" Checkbox',
        'show_remember_me_desc' => 'Allow users to keep their sign-in session active on this device.',
        'show_forgot_password' => 'Show "Forgot Password" Link',
        'show_forgot_password_desc' => 'Show password recovery link when password reset is enabled.',
        'show_password_toggle' => 'Show Password Visibility Toggle (Eye)',
        'show_password_toggle_desc' => 'Button to toggle password character visibility.',
        'caps_hint' => 'Caps Lock Warning Indicator',
        'caps_hint_desc' => 'Display an inline hint when keyboard Caps Lock is active.',
        'show_footer' => 'Show Footer Note',
        'footer_text' => 'Footer Text',
        'footer_placeholder' => '© 2026 School E-Presence...',

        // Retro
        'paper_tone' => 'Vintage Paper Tone',
        'paper_tones' => [
            'manila' => 'Classic Manila',
            'cream' => 'Classic Manila',
            'sepia' => 'Warm Sepia',
            'gray' => 'Archival Gray',
        ],
        'grain_intensity' => 'Paper Grain Intensity (%)',
        'show_stamp' => 'Show Official Gate Stamp',
        'stamp_text' => 'Stamp Text',

        // Animated
        'animation_style' => 'Background Animation Style',
        'animation_styles' => [
            'aurora' => 'Fluid Mesh Aurora',
            'signal' => 'RFID Signal Pulse Waves',
            'particles' => 'Subtle Canvas Particles',
            'gradient' => 'Fluid Mesh Aurora',
            'bubbles' => 'RFID Signal Pulse Waves',
        ],
        'animation_speed' => 'Animation Speed',
        'animation_speeds' => [
            'slow' => 'Slow & Calming',
            'normal' => 'Moderate / Normal',
            'fast' => 'Dynamic / Fast',
        ],
        'animation_enabled' => 'Enable Dynamic Background',
        'color_a' => 'Gradient Primary Color',
        'color_b' => 'Gradient Secondary Color',

        // Modern
        'layout' => 'Card Layout',
        'layouts' => [
            'split' => 'Split Screen (Hero & Form Panels)',
            'centered' => 'Centered Frosted Glass Card',
        ],
        'overlay_opacity' => 'Dark Overlay Opacity (%)',
        'glass_effect' => 'Frosted Glass Effect (Backdrop Blur)',
        'show_feature_highlights' => 'Show Feature Highlights Bulletins',
    ],

    'highlights' => [
        'attendance' => 'High-speed RFID Gate Attendance',
        'parent' => 'Instant Parent App & Push Alerts',
        'offline' => 'Resilient Edge Kiosk Terminals',
    ],

    'actions' => [
        'save' => 'Save Appearance Settings',
        'saved_success' => 'Login appearance successfully updated.',
        'reset' => 'Reset to Default Classic',
        'reset_confirm' => 'Are you sure you want to revert all login appearance options to default Classic?',
        'open_tab' => 'Open Full Tab',
        'device_desktop' => 'Desktop View',
        'device_mobile' => 'Mobile View',
        'mode_light' => 'Switch to Light Mode',
        'mode_dark' => 'Switch to Dark Mode',
        'toggle_dark_mode' => 'Toggle Dark / Light Mode',
        'back_home' => 'Home',
    ],

    'active_badge' => 'Active',

    'preview' => [
        'banner' => 'PREVIEW MODE — Credentials and authentication actions are disabled.',
        'loading' => 'Loading theme preview...',
        'last_updated' => 'Last updated: :time',
        'target_index' => 'Landing Page',
        'target_login' => 'Login Page',
        'mode_dark_short' => 'Dark',
        'mode_light_short' => 'Light',
    ],

    'index' => [
        'default_tagline' => 'School RFID Attendance & Presence Management System',
        'menu_aria_label' => 'Main Attendance Menu',
        'login_title' => 'Application Login',
        'login_desc' => 'Portal for Teachers, Staff & Administrators',
        'gate_scan_title' => 'Gate Attendance',
        'gate_scan_desc' => 'Self-Service RFID Scanner Kiosk (Students & Staff)',
        'class_scan_title' => 'Class Attendance',
        'class_scan_desc' => 'Record Classroom Lesson & Subject Sessions',
        'footer_rights' => 'All rights reserved.',
    ],

    'caps_lock' => 'Caps Lock is on',
    'caps_lock_warning' => 'Caps Lock is on.',
    'preview_banner' => 'Appearance preview. This form cannot be submitted.',

    'retro' => [
        'caption' => 'Attendance Register',
    ],

    'modern' => [
        'tagline' => 'Student and staff attendance, recorded from the gate.',
        'greeting' => [
            'default' => 'Welcome',
            'morning' => 'Good morning',
            'noon' => 'Good afternoon',
            'afternoon' => 'Good afternoon',
            'night' => 'Good evening',
        ],
        'point_1' => 'RFID cards are read at the gate in seconds.',
        'point_2' => 'Parents are told the moment their child arrives.',
        'point_3' => 'Keeps recording even when the network drops.',
    ],
];
