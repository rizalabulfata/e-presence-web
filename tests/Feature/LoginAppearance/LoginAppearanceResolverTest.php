<?php

declare(strict_types=1);

use App\Domain\LoginAppearance\DTO\LoginThemeOptions;
use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('resolver returns classic fallback when database table is empty', function () {
    $resolver = new LoginAppearanceResolver;

    expect($resolver->theme())->toBe(LoginTheme::Classic)
        ->and($resolver->options())->toBeInstanceOf(LoginThemeOptions::class)
        ->and($resolver->options()->title)->toBe('School E-Presence');
});

test('resolver caches active theme and options until model changes', function () {
    $setting = LoginAppearanceSetting::create([
        'id' => 1,
        'theme' => LoginTheme::Retro,
        'options' => [
            'paper_tone' => 'sepia',
            'grain_intensity' => 75,
        ],
    ]);

    $resolver = new LoginAppearanceResolver;
    expect($resolver->theme())->toBe(LoginTheme::Retro)
        ->and($resolver->options()->paper_tone)->toBe('sepia')
        ->and($resolver->options()->grain_intensity)->toBe(75);

    // Update via model triggers cache invalidation
    $setting->update([
        'theme' => LoginTheme::Modern,
        'options' => ['layout' => 'centered'],
    ]);

    expect($resolver->theme())->toBe(LoginTheme::Modern)
        ->and($resolver->options()->layout)->toBe('centered');
});

test('resolver handles preview token override without altering persisted cache', function () {
    LoginAppearanceSetting::create([
        'id' => 1,
        'theme' => LoginTheme::Classic,
        'options' => [],
    ]);

    $resolver = new LoginAppearanceResolver;
    $token = $resolver->createPreviewToken(LoginTheme::Animated->value, [
        'animation_style' => 'particles',
    ]);

    // Regular resolve returns persistent setting
    expect($resolver->theme())->toBe(LoginTheme::Classic);

    // Apply preview token
    expect($resolver->applyPreviewToken($token))->toBeTrue()
        ->and($resolver->theme())->toBe(LoginTheme::Animated)
        ->and($resolver->options()->animation_style)->toBe('particles');
});

test('dto merges data safely and enforces bounds', function () {
    $dto = LoginThemeOptions::fromArray([
        'grain_intensity' => 999, // Should clamp to 100
        'paper_tone' => 'invalid_tone', // Should fallback to cream
        'unknown_rogue_key' => 'evil_payload', // Should be omitted
        'accent_color' => '#10b981',
    ]);

    expect($dto->grain_intensity)->toBe(100)
        ->and($dto->paper_tone)->toBe('manila')
        ->and($dto->accent_color)->toBe('#10b981')
        ->and(array_key_exists('unknown_rogue_key', $dto->toArray()))->toBeFalse();
});
