<?php

test('scanner route renders scan view with inertia', function () {
    $response = $this->get('/scan');

    $response->assertSuccessful();
    $response->assertSee(config('app.name').' Scanner PWA');
    $response->assertSee('/scan/manifest.json');
});

test('filament admin and scan routes coexist without conflict', function () {
    $scanResponse = $this->get('/scan');
    $scanResponse->assertSuccessful();

    $adminResponse = $this->get('/admin/login');
    $adminResponse->assertSuccessful();
    $adminResponse->assertDontSee(config('app.name').' Scanner PWA');
});

test('scanner pwa manifest and service worker routes return valid files', function () {
    $manifest = $this->get('/scan/manifest.json');
    $manifest->assertSuccessful();
    $manifest->assertHeader('Content-Type', 'application/manifest+json');
    $manifest->assertJson([
        'name' => config('app.name').' Scanner',
        'short_name' => config('app.name'),
    ]);

    $sw = $this->get('/scan/sw.js');
    $sw->assertSuccessful();
    $sw->assertHeader('Content-Type', 'application/javascript');
    $sw->assertHeader('Service-Worker-Allowed', '/scan');
});
