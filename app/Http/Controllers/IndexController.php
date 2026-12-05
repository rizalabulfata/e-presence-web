<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IndexController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var LoginAppearanceResolver $resolver */
        $resolver = app(LoginAppearanceResolver::class);

        $isPreview = $request->hasValidSignature() && ($request->filled('preview_token') || $request->boolean('lp_preview'));
        if ($isPreview && $request->filled('preview_token')) {
            $resolver->applyPreviewToken((string) $request->query('preview_token'));
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Robots-Tag: noindex, nofollow');
        }

        $theme = $resolver->theme();
        $options = $resolver->options();

        return view('index', [
            'theme' => $theme->value,
            'options' => $options->toArray(),
            'preview' => $isPreview,
            'isDark' => $request->has('lp_dark') ? $request->boolean('lp_dark') : null,
        ]);
    }
}
