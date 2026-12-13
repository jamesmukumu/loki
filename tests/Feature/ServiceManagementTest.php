<?php

use App\Models\services;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('services list is paginated and searchable by name description and publication status', function () {
    $user = User::factory()->admin()->create();
    services::factory()->for($user)->count(11)->create();
    $published = services::factory()->for($user)->create(['name' => 'Mobile Design', 'description' => 'Unique smartphone apps.', 'is_published' => true]);

    $this->actingAs($user)->get(route('services.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Services/Index')->has('services.data', 10)->where('services.total', 12)
        ->where('services.data.0.id', $published->id));
    $this->get(route('services.index', ['search' => 'smartphone', 'status' => 'published']))
        ->assertInertia(fn (Assert $page) => $page->where('services.total', 1)->where('services.data.0.id', $published->id));
    $this->get(route('services.index', ['search' => 'Mobile Design', 'status' => 'draft']))
        ->assertInertia(fn (Assert $page) => $page->where('services.total', 0));
});

test('edit form receives the current service and image', function () {
    Storage::fake('public');
    $service = services::factory()->create();

    $this->actingAs($service->user)->get(route('services.edit', $service))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Services/Create')
        ->where('service.name', $service->name)->where('service.image_url', Storage::disk('public')->url($service->image_path)));
});

test('service listings load creator names in one query without exposing private user fields', function () {
    $viewer = User::factory()->admin()->create();
    $first = services::factory()->create();
    $second = services::factory()->create();
    $firstCreator = $first->user->name;
    $secondCreator = $second->user->name;
    $creatorQueries = [];
    DB::listen(function (QueryExecuted $query) use (&$creatorQueries): void {
        if (str_contains($query->sql, 'from "users"')) {
            $creatorQueries[] = $query->sql;
        }
    });

    $this->actingAs($viewer)->get(route('services.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('services.data', 2)
            ->where('services.data.0.user', ['id' => $second->user_id, 'name' => $secondCreator])
            ->where('services.data.1.user', ['id' => $first->user_id, 'name' => $firstCreator]));

    expect($creatorQueries)->toHaveCount(1);
});

test('editing without a replacement preserves the image publication flag and owner', function () {
    Storage::fake('public');
    Log::spy();
    $service = services::factory()->create(['is_published' => true]);
    $editor = User::factory()->admin()->create();
    Storage::disk('public')->put($service->image_path, 'original image');

    $this->actingAs($editor)->patch(route('services.update', $service), [
        'name' => 'Updated Design', 'description' => str_repeat('a', 500), 'image' => null,
        'user_id' => $editor->id, 'image_path' => 'untrusted.jpg',
    ])->assertRedirect(route('services.index'))->assertSessionHas('success', 'Service updated successfully.');

    $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => 'Updated Design', 'service_slug' => 'updated-design',
        'user_id' => $service->user_id, 'image_path' => $service->image_path, 'is_published' => true]);
    Storage::disk('public')->assertExists($service->image_path);
    Log::shouldHaveReceived('info')->with('Service updated.', ['service_id' => $service->id, 'user_id' => $editor->id])->once();
});

test('multipart edits replace images and accept the unchanged name', function () {
    Storage::fake('public');
    $service = services::factory()->create();
    Storage::disk('public')->put($service->image_path, 'original');

    $this->actingAs($service->user)->post(route('services.update', $service), [
        '_method' => 'patch', 'name' => $service->name, 'description' => 'Updated description.',
        'image' => UploadedFile::fake()->image('replacement.png'),
    ])->assertSessionHasNoErrors()->assertRedirect(route('services.index'));

    Storage::disk('public')->assertMissing($service->image_path);
    Storage::disk('public')->assertExists($service->fresh()->image_path);
    $this->assertDatabaseHas('services', ['id' => $service->id, 'description' => 'Updated description.']);
});

test('invalid edits return 422 and leave the original record and image intact', function (string $field, Closure $value, string $error) {
    Storage::fake('public');
    $service = services::factory()->create(['name' => 'Original Design', 'service_slug' => 'original-design']);
    Storage::disk('public')->put($service->image_path, 'original');

    $this->actingAs($service->user)->patchJson(route('services.update', $service), [
        'name' => $service->name, 'description' => 'Updated description.', $field => $value(),
    ])->assertUnprocessable()->assertJsonValidationErrors($error);

    $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => $service->name, 'description' => $service->description]);
    Storage::disk('public')->assertExists($service->image_path);
    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
})->with([
    'description limit' => ['description', fn () => str_repeat('a', 501), 'description'],
    'required name' => ['name', fn () => '', 'name'],
    'invalid image' => ['image', fn () => UploadedFile::fake()->image('animation.gif'), 'image'],
    'slug collision' => ['name', function () {
        services::factory()->create(['name' => 'Other Design', 'service_slug' => 'other-design']);

        return 'Other--Design';
    }, 'service_slug'],
]);

test('failed updates keep the old image and remove the replacement', function () {
    Storage::fake('public');
    Log::spy();
    Exceptions::fake();
    $service = services::factory()->create();
    Storage::disk('public')->put($service->image_path, 'original');
    DB::statement("CREATE TRIGGER fail_service_update BEFORE UPDATE ON services BEGIN SELECT RAISE(ABORT, 'update failed'); END");

    $this->actingAs($service->user)->patchJson(route('services.update', $service), [
        'name' => 'Updated Design', 'description' => 'Changed.', 'image' => UploadedFile::fake()->image('replacement.png'),
    ])->assertInternalServerError();

    $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => $service->name, 'image_path' => $service->image_path]);
    Storage::disk('public')->assertExists($service->image_path);
    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
    Exceptions::assertReported(QueryException::class);
    Log::shouldHaveReceived('error')->with('Service update failed.', Mockery::type('array'))->once();
});

test('deleting services removes the record and image and logs the action', function () {
    Storage::fake('public');
    Log::spy();
    $service = services::factory()->create();
    $user = $service->user;
    Storage::disk('public')->put($service->image_path, 'original');

    $this->actingAs($user)->delete(route('services.destroy', $service))
        ->assertRedirect(route('services.index'))->assertSessionHas('success', 'Service deleted successfully.');

    $this->assertModelMissing($service);
    Storage::disk('public')->assertMissing($service->image_path);
    Log::shouldHaveReceived('info')->with('Service deleted.', ['service_id' => $service->id, 'user_id' => $user->id])->once();
});

test('failed deletions keep the record and its image', function () {
    Storage::fake('public');
    Exceptions::fake();
    Log::spy();
    $service = services::factory()->create();
    Storage::disk('public')->put($service->image_path, 'original');
    DB::statement("CREATE TRIGGER fail_service_delete BEFORE DELETE ON services BEGIN SELECT RAISE(ABORT, 'delete failed'); END");

    $this->actingAs($service->user)->deleteJson(route('services.destroy', $service))->assertInternalServerError();

    $this->assertModelExists($service);
    Storage::disk('public')->assertExists($service->image_path);
    Exceptions::assertReported(QueryException::class);
    Log::shouldHaveReceived('error')->with('Service deletion failed.', Mockery::type('array'))->once();
});

test('guests cannot list edit update or delete services', function () {
    Storage::fake('public');
    $service = services::factory()->create();
    Storage::disk('public')->put($service->image_path, 'original');

    $this->get(route('services.index'))->assertRedirect(route('login'));
    $this->get(route('services.edit', $service))->assertRedirect(route('login'));
    $this->patchJson(route('services.update', $service), [])->assertUnauthorized();
    $this->deleteJson(route('services.destroy', $service))->assertUnauthorized();

    $this->assertModelExists($service);
    Storage::disk('public')->assertExists($service->image_path);
});

test('missing services return 404 for edit update and deletion', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->get(route('services.edit', 999))->assertNotFound();
    $this->patchJson(route('services.update', 999), [])->assertNotFound();
    $this->deleteJson(route('services.destroy', 999))->assertNotFound();
});

test('the public homepage exposes only published service cards', function () {
    Storage::fake('public');
    services::factory()->create(['name' => 'Private draft']);
    $published = services::factory()->create(['name' => 'Web Design', 'description' => 'Business websites.', 'is_published' => true]);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Welcome')
        ->has('services', 1)->where('services.0', [
            'id' => $published->id, 'name' => 'Web Design', 'description' => 'Business websites.',
            'image_url' => Storage::disk('public')->url($published->image_path),
        ]));
});

test('the homepage has no service cards when all services are drafts', function () {
    services::factory()->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('services', 0));
});

test('publication actions change public visibility without editing other fields', function (bool $publish) {
    Log::spy();
    $service = services::factory()->create(['is_published' => ! $publish]);
    $user = $service->user;

    $this->actingAs($user)->from(route('services.index', ['status' => $publish ? 'draft' : 'published']))
        ->patch(route('services.publication', $service), ['is_published' => $publish, 'name' => 'Ignored name'])
        ->assertRedirect(route('services.index', ['status' => $publish ? 'draft' : 'published']))
        ->assertSessionHas('success', $publish ? 'Service published successfully.' : 'Service unpublished successfully.');

    $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => $service->name,
        'is_published' => $publish, 'user_id' => $service->user_id, 'image_path' => $service->image_path]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('services', $publish ? 1 : 0));
    Log::shouldHaveReceived('info')->with('Service publication updated.', [
        'service_id' => $service->id, 'user_id' => $user->id, 'is_published' => $publish,
    ])->once();
})->with([true, false]);

test('invalid publication payloads return 422 without publishing', function (array $payload) {
    $service = services::factory()->create();

    $this->actingAs($service->user)->patchJson(route('services.publication', $service), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('is_published');

    $this->assertDatabaseHas('services', ['id' => $service->id, 'is_published' => false]);
})->with(['missing status' => [[]], 'invalid status' => [['is_published' => 'invalid']]]);

test('publication requires authentication and existing services', function () {
    $service = services::factory()->create();

    $this->patchJson(route('services.publication', $service), ['is_published' => true])->assertUnauthorized();
    $this->actingAs($service->user)->patchJson(route('services.publication', 999), ['is_published' => true])->assertNotFound();

    $this->assertDatabaseHas('services', ['id' => $service->id, 'is_published' => false]);
});

test('failed publication changes log errors and keep the existing status', function () {
    Exceptions::fake();
    Log::spy();
    $service = services::factory()->create();
    DB::statement("CREATE TRIGGER fail_publication BEFORE UPDATE ON services BEGIN SELECT RAISE(ABORT, 'publication failed'); END");

    $this->actingAs($service->user)->patchJson(route('services.publication', $service), ['is_published' => true])
        ->assertInternalServerError();

    $this->assertDatabaseHas('services', ['id' => $service->id, 'is_published' => false]);
    Exceptions::assertReported(QueryException::class);
    Log::shouldHaveReceived('error')->with('Service publication failed.', Mockery::type('array'))->once();
});
