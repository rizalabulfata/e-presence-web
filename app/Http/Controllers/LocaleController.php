<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', SetLocale::SUPPORTED_LOCALES)],
        ]);

        return $this->applyLocale($request, (string) $validated['locale']);
    }

    public function show(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        if (! in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            abort(404);
        }

        return $this->applyLocale($request, $locale);
    }

    protected function applyLocale(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        LanguageSwitch::switchLocale($locale);
        app()->setLocale($locale);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'locale' => $locale,
            ]);
        }

        return redirect()->back();
    }
}
