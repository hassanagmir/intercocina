<?php

test('redirects to the public website', function () {
    $response = $this->get('/');

    $response->assertRedirect('https://intercocina.com');
});
