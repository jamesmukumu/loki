<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders and shares the validated theme cookie', function (?string $cookie, string $preference) {
    config(['inertia.ssr.enabled' => false]);
    if ($cookie !== null) {
        $this->withUnencryptedCookie('loki-theme', $cookie);
    }

    $response = $this->get('/');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('theme.preference', $preference))
        ->assertSee('style="color-scheme: '.($preference === 'dark' ? 'dark' : 'light').'"', false);
})->with([
    'dark preference' => ['dark', 'dark'],
    'light preference' => ['light', 'light'],
    'system preference' => ['system', 'system'],
    'missing cookie' => [null, 'system'],
    'invalid cookie' => ['invalid', 'system'],
]);
