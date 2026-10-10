<?php

test('admin login page is accessible', function () {
    $response = $this->get('/admin/login');

    $response->assertSuccessful();
});
