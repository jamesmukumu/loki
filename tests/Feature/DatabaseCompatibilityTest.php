<?php

use App\EnquiryService;
use App\Models\contacts;
use App\Models\enquiries;
use App\Models\partners;
use App\Models\services;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('model boolean enum date and password casts survive database round trips', function (bool $enabled) {
    $user = User::factory()->create(['is_admin' => $enabled]);
    $service = services::factory()->for($user)->create(['is_published' => $enabled]);
    $partner = partners::factory()->for($user)->create(['published' => $enabled]);
    $enquiry = enquiries::factory()->create(['is_resolved' => $enabled, 'service_needed' => EnquiryService::Cloud]);

    $user = $user->fresh();
    expect($user->is_admin)->toBe($enabled);
    expect($user->email_verified_at)->toBeInstanceOf(CarbonInterface::class);
    expect(Hash::check('password', $user->password))->toBeTrue();
    expect($service->fresh()->toArray()['is_published'])->toBe($enabled);
    expect($partner->fresh()->toArray()['published'])->toBe($enabled);
    expect($enquiry->fresh()->is_resolved)->toBe($enabled);
    expect($enquiry->fresh()->service_needed)->toBe(EnquiryService::Cloud);
    expect($enquiry->fresh()->toArray()['service_needed'])->toBe('cloud_computing&hosting');
})->with(['enabled' => true, 'disabled' => false]);

test('contact JSON and a 255 character multibyte office location persist without truncation', function () {
    $user = User::factory()->admin()->create();
    $location = str_repeat('界', 254).'🏢';
    $socials = [
        ['name' => 'Équipe', 'link' => 'https://example.com/team', 'icon' => 'website'],
        ['name' => 'GitHub', 'link' => 'https://github.com/example', 'icon' => 'github'],
    ];
    $payload = contacts::factory()->make()->only(contacts::PUBLIC_FIELDS);

    $this->actingAs($user)->post(route('contacts.store'), [
        ...$payload, 'office_location' => $location, 'social_media_accounts' => $socials,
    ])->assertSessionHasNoErrors()->assertRedirect(route('contacts.index'));

    $contact = contacts::sole();
    expect($contact->office_location)->toBe($location);
    expect($contact->social_media_accounts)->toEqual($socials);
    expect(array_column($contact->social_media_accounts, 'name'))->toBe(['Équipe', 'GitHub']);

    $this->patch(route('contacts.update'), [
        ...$payload, 'office_location' => $location, 'social_media_accounts' => [],
    ])->assertSessionHasNoErrors()->assertRedirect(route('contacts.index'));

    expect($contact->fresh()->social_media_accounts)->toBe([]);
});

test('partial enquiry reference searches preserve values larger than the JavaScript integer range', function () {
    $user = User::factory()->admin()->create();
    $enquiry = enquiries::factory()->create();
    $enquiry->ref = '9007199254740993';
    $enquiry->save();

    $this->actingAs($user)->get(route('consultations.index', ['search' => '71992547']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('consultations.data', 1)
        ->where('consultations.data.0.ref', '9007199254740993'));

    expect($enquiry->fresh()->ref)->toBe('9007199254740993');
});

test('service publication persists booleans and filters the public service list', function () {
    $user = User::factory()->admin()->create();
    $service = services::factory()->for($user)->create();

    $this->actingAs($user)->patch(route('services.publication', $service), ['is_published' => true])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($service->fresh()->is_published)->toBeTrue();
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('services', 1)->where('services.0.id', $service->id));

    $this->patch(route('services.publication', $service), ['is_published' => false])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($service->fresh()->is_published)->toBeFalse();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('services', 0));
});
