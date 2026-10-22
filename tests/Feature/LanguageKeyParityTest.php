<?php

declare(strict_types=1);

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

test('lang: key parity between id and en with no empty values', function () {
    $idPath = base_path('lang/id');
    $enPath = base_path('lang/en');

    expect(is_dir($idPath))->toBeTrue()
        ->and(is_dir($enPath))->toBeTrue();

    $idFiles = glob($idPath.'/*.php') ?: [];
    $enFiles = glob($enPath.'/*.php') ?: [];

    $idFileNames = array_map('basename', $idFiles);
    $enFileNames = array_map('basename', $enFiles);

    sort($idFileNames);
    sort($enFileNames);

    expect($idFileNames)->toBe($enFileNames, 'The list of translation files in lang/id and lang/en must be identical.');

    $flatten = function (array $array, string $prefix = '') use (&$flatten): array {
        $result = [];
        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $result = array_merge($result, $flatten($value, $fullKey));
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    };

    foreach ($idFileNames as $fileName) {
        $idData = require $idPath.'/'.$fileName;
        $enData = require $enPath.'/'.$fileName;

        expect(is_array($idData))->toBeTrue("lang/id/{$fileName} must return an array")
            ->and(is_array($enData))->toBeTrue("lang/en/{$fileName} must return an array");

        $idFlat = $flatten($idData);
        $enFlat = $flatten($enData);

        $idKeys = array_keys($idFlat);
        $enKeys = array_keys($enFlat);

        sort($idKeys);
        sort($enKeys);

        $missingInEn = array_diff($idKeys, $enKeys);
        $missingInId = array_diff($enKeys, $idKeys);

        expect($missingInEn)->toBeEmpty("Keys in lang/id/{$fileName} missing from lang/en/{$fileName}: ".implode(', ', $missingInEn))
            ->and($missingInId)->toBeEmpty("Keys in lang/en/{$fileName} missing from lang/id/{$fileName}: ".implode(', ', $missingInId));

        foreach ($idFlat as $key => $val) {
            expect($val)->not->toBeNull("Value for '{$key}' in lang/id/{$fileName} must not be null")
                ->and(trim((string) $val))->not->toBeEmpty("Value for '{$key}' in lang/id/{$fileName} must not be empty string");
        }

        foreach ($enFlat as $key => $val) {
            expect($val)->not->toBeNull("Value for '{$key}' in lang/en/{$fileName} must not be null")
                ->and(trim((string) $val))->not->toBeEmpty("Value for '{$key}' in lang/en/{$fileName} must not be empty string");
        }
    }
});

test('lang: set locale middleware respects precedence and configures carbon', function () {
    $middleware = new SetLocale;

    // 1. Authenticated user preference
    $user = User::factory()->make(['locale' => 'en']);
    $request = Request::create('/admin');
    $request->setUserResolver(fn () => $user);

    $middleware->handle($request, function ($req) {
        expect(app()->getLocale())->toBe('en')
            ->and(Carbon::getLocale())->toBe('en')
            ->and(CarbonImmutable::getLocale())->toBe('en');

        return new Response;
    });

    // 2. Accept-Language header for API
    $apiReq = Request::create('/api/v1/me', 'GET', [], [], [], [
        'HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.9',
    ]);
    $middleware->handle($apiReq, function ($req) {
        expect(app()->getLocale())->toBe('en');

        return new Response;
    });

    // 3. School default locale
    $school = School::create([
        'name' => 'SMA Bali',
        'code' => 'SMABAL',
        'locale' => 'id',
    ]);
    app(CurrentSchool::class)->set($school->id);

    $guestReq = Request::create('/admin');
    $middleware->handle($guestReq, function ($req) {
        expect(app()->getLocale())->toBe('id');

        return new Response;
    });
});
