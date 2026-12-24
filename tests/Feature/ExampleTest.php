<?php

use Inertia\Testing\AssertableInertia as Assert;

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('renders homepage SEO metadata without the SSR server', function () {
    config(['inertia.ssr.enabled' => false]);

    $response = $this->get('/?utm_source=example');

    $response->assertOk()
        ->assertSee('<title inertia>Software Development &amp; Web Design in Kenya | Loki</title>', false)
        ->assertSee('name="description"', false)
        ->assertSee('rel="canonical" href="https://lokitechnologies.co.ke/"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('name="twitter:card"', false)
        ->assertSee('application/ld+json', false);
    expect(substr_count($response->getContent(), '<title'))->toBe(1);
});

it('does not index the private login page', function () {
    config(['inertia.ssr.enabled' => false]);

    $this->get('/login')->assertOk()
        ->assertSee('name="robots" content="noindex, nofollow"', false)
        ->assertDontSee('rel="canonical" href="https://lokitechnologies.co.ke/"', false);
});

it('serves same-origin homepage assets without prefetching private page bundles', function () {
    config(['inertia.ssr.enabled' => false]);
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $adminBundle = $manifest['resources/js/Pages/Dashboard.jsx']['file'];

    $response = $this->get('http://lokitechnologies.co.ke/');

    $response->assertOk()
        ->assertSee('src="/build/assets/', false)
        ->assertSee('href="/build/assets/', false)
        ->assertSee('href="/favicon.svg"', false)
        ->assertDontSee('http://lokitechnologies.co.ke/build/', false)
        ->assertDontSee($adminBundle, false);

    expect($response->headers->get('Link'))->not->toContain('http://lokitechnologies.co.ke/build/');
});

it('recognizes HTTPS from the configured reverse proxy without trusting its host header', function () {
    config(['inertia.ssr.enabled' => false, 'trustedproxy.proxies' => ['172.17.0.1']]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'untrusted.example'])
        ->get('http://lokitechnologies.co.ke/');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ziggy.url', 'https://lokitechnologies.co.ke')
            ->where('ziggy.location', 'https://lokitechnologies.co.ke'));
});

it('ignores forwarded scheme headers from an untrusted peer and preserves local HTTP', function () {
    config(['inertia.ssr.enabled' => false, 'trustedproxy.proxies' => ['172.17.0.1']]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])
        ->withHeader('X-Forwarded-Proto', 'https')
        ->get('http://localhost/');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ziggy.url', 'http://localhost')
            ->where('ziggy.location', 'http://localhost'));
});
