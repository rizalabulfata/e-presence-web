<?php

test('scanner route renders scan view with inertia', function () {
    $response = $this->get('/scan');

    $response->assertSuccessful();
    $response->assertSee('SchoolAbsen Scanner PWA');
    $response->assertSee('/scan/manifest.json');
});

test('filament admin and scan routes coexist without conflict', function () {
    $scanResponse = $this->get('/scan');
    $scanResponse->assertSuccessful();

    $adminResponse = $this->get('/admin/login');
    $adminResponse->assertSuccessful();
    $adminResponse->assertDontSee('SchoolAbsen Scanner PWA');
});
