<?php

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
