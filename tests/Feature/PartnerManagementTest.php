<?php

use App\Models\partners;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function partnerPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Example Partner', 'website_link' => 'https://example.com',
        'contact_email' => 'partner@example.com', 'contact_phone' => '+254712345678',
        'image' => UploadedFile::fake()->image('logo.png'),
    ], $overrides);
}

test('admins can open the partner list and creation form', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('partners.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Partners/Index')->has('partners.data', 0));
    $this->get(route('partners.create'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Partners/Create'));
});

test('partner creation saves a draft and controls slug ownership and image path', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('partners.store'), partnerPayload([
        'user_id' => 999, 'slug' => 'tampered', 'image_path' => 'tampered.png', 'published' => true,
    ]))->assertRedirect(route('partners.index'))->assertSessionHas('success');

    $this->assertDatabaseCount('partners', 1);
    $this->assertDatabaseHas('partners', ['name' => 'Example Partner', 'slug' => 'example-partner', 'user_id' => $admin->id, 'published' => false]);
    $partner = partners::sole();
    expect($partner->image_path)->toStartWith('partners/')->not->toBe('tampered.png');
    Storage::disk('public')->assertExists($partner->image_path);
});

test('admins edit partners without replacing their logos or changing their creator', function () {
    Storage::fake('public');
    $owner = User::factory()->admin()->create();
    $partner = partners::factory()->for($owner)->create();
    Storage::disk('public')->put($partner->image_path, 'old logo');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('partners.edit', $partner))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Partners/Create')->where('partner.id', $partner->id)->has('partner.image_url'));
    $this->patch(route('partners.update', $partner), partnerPayload(['image' => null, 'user_id' => $admin->id]))
        ->assertRedirect(route('partners.index'))->assertSessionHas('success');

    $this->assertDatabaseHas('partners', ['id' => $partner->id, 'name' => 'Example Partner', 'user_id' => $owner->id, 'image_path' => $partner->image_path]);
    Storage::disk('public')->assertExists($partner->image_path);
});

test('logo replacement removes the old file only after saving the new one', function () {
    Storage::fake('public');
    $partner = partners::factory()->create();
    Storage::disk('public')->put($partner->image_path, 'old logo');

    $this->actingAs(User::factory()->admin()->create())->patch(route('partners.update', $partner), partnerPayload())
        ->assertRedirect(route('partners.index'));

    Storage::disk('public')->assertMissing($partner->image_path);
    Storage::disk('public')->assertExists($partner->fresh()->image_path);
});

test('failed partner persistence removes the new logo and preserves existing data and logo', function () {
    Storage::fake('public');
    Exceptions::fake();
    $partner = partners::factory()->create();
    Storage::disk('public')->put($partner->image_path, 'old logo');
    partners::saving(fn () => throw new RuntimeException('Simulated persistence failure'));

    try {
        $this->actingAs(User::factory()->admin()->create())->patch(route('partners.update', $partner), partnerPayload())->assertServerError();
    } finally {
        partners::flushEventListeners();
    }

    expect($partner->fresh()->name)->toBe($partner->name);
    expect(Storage::disk('public')->allFiles())->toBe([$partner->image_path]);
    Exceptions::assertReported(RuntimeException::class);
});

test('admins can publish and unpublish partners without editing details', function (bool $published) {
    $partner = partners::factory()->create(['published' => ! $published]);

    $this->actingAs(User::factory()->admin()->create())->from(route('partners.index'))
        ->patch(route('partners.publication', $partner), ['published' => $published])->assertRedirect(route('partners.index'));

    expect($partner->fresh()->published)->toBe($published);
    expect($partner->fresh()->name)->toBe($partner->name);
})->with([true, false]);

test('publication rejects invalid values', function () {
    $partner = partners::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->patch(route('partners.publication', $partner), ['published' => 'invalid'])
        ->assertSessionHasErrors('published');

    expect($partner->fresh()->published)->toBeFalse();
});

test('admins can delete partners and their logos', function () {
    Storage::fake('public');
    $partner = partners::factory()->create();
    Storage::disk('public')->put($partner->image_path, 'logo');

    $this->actingAs(User::factory()->admin()->create())->delete(route('partners.destroy', $partner))->assertRedirect(route('partners.index'));

    $this->assertModelMissing($partner);
    Storage::disk('public')->assertMissing($partner->image_path);
});

test('partner search and publication filters select matching records', function () {
    $owner = User::factory()->admin()->create();
    $match = partners::factory()->for($owner)->create(['name' => 'Alpha Studio', 'published' => true]);
    partners::factory()->for($owner)->create(['name' => 'Alpha Draft']);
    partners::factory()->for($owner)->create(['name' => 'Other Studio', 'published' => true]);

    $this->actingAs($owner)->get(route('partners.index', ['search' => 'Alpha', 'status' => 'published']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('partners.data', 1)->where('partners.data.0.id', $match->id)->where('filters.search', 'Alpha'));
});

test('partner listings paginate with a deterministic newest first order', function () {
    $owner = User::factory()->admin()->create();
    partners::factory()->for($owner)->count(11)->create();
    $latest = partners::query()->orderByDesc('id')->first();

    $this->actingAs($owner)->get(route('partners.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('partners.data', 10)->where('partners.total', 11)->where('partners.data.0.id', $latest->id));
    $this->get(route('partners.index', ['page' => 2]))->assertOk()->assertInertia(fn (Assert $page) => $page->has('partners.data', 1));
});

test('public partner data includes only published names logos and website links', function () {
    $published = partners::factory()->create(['published' => true]);
    partners::factory()->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('partners', [[
        'id' => $published->id, 'name' => $published->name,
        'image_url' => Storage::disk('public')->url($published->image_path), 'website_link' => $published->website_link,
    ]]));
});

test('public partners are empty before publication', function () {
    partners::factory()->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('partners', 0));
});

test('partner validation rejects unsafe or missing fields before any upload is stored', function (string $field, mixed $value) {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create())->post(route('partners.store'), partnerPayload([$field => $value]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('partners', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'missing name' => ['name', ''], 'long name' => ['name', str_repeat('a', 256)],
    'unsafe website' => ['website_link', 'javascript:alert(1)'], 'missing website' => ['website_link', ''],
    'invalid email' => ['contact_email', 'invalid'], 'missing phone' => ['contact_phone', ''],
    'invalid phone' => ['contact_phone', 'invalid'], 'missing image' => ['image', null],
]);

test('partner validation rejects duplicate unique fields', function (string $field) {
    Storage::fake('public');
    $partner = partners::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->post(route('partners.store'), partnerPayload([$field => $partner->{$field}]))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('partners', 1);
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with(['name', 'website_link', 'contact_email', 'contact_phone']);

test('partner validation rejects SVG and oversized logos', function (string $kind) {
    Storage::fake('public');
    $image = $kind === 'svg' ? UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')
        : UploadedFile::fake()->image('logo.png')->size(5121);

    $this->actingAs(User::factory()->admin()->create())->post(route('partners.store'), partnerPayload(['image' => $image]))->assertSessionHasErrors('image');

    $this->assertDatabaseCount('partners', 0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with(['svg', 'large']);
