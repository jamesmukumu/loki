<?php

use App\Models\services;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\File\File;

test('authenticated users can open the service creation page', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->get(route('services.create'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Services/Create'));
});

test('guests cannot open the service creation page', function () {
    $this->get(route('services.create'))->assertRedirect(route('login'));
});

test('admin form submissions create drafts and redirect with a success message', function () {
    Storage::fake('public');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->withHeader('X-Inertia', 'true')->post(route('services.store'), [
        'name' => 'Web Design', 'description' => 'Websites for businesses.',
        'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertRedirect(route('services.create'))->assertSessionHas('success', 'Service created successfully.');

    $this->assertDatabaseHas('services', ['name' => 'Web Design', 'is_published' => false, 'user_id' => $user->id]);
    Storage::disk('public')->assertExists(services::sole()->image_path);
});

test('admin form validation redirects with field errors and preserves entered text', function () {
    Storage::fake('public');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->from(route('services.create'))->post(route('services.store'), [
        'name' => 'Web Design', 'description' => 'Websites for businesses.',
    ])->assertRedirect(route('services.create'))->assertSessionHasErrors('image')
        ->assertSessionHasInput('name', 'Web Design')->assertSessionHasInput('description', 'Websites for businesses.');

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('authenticated users create services with server controlled ownership paths and slugs', function (string $extension, bool $published) {
    Storage::fake('public');
    Log::spy();
    $user = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $payload = [
        'name' => 'Web Design',
        'description' => 'Websites for businesses.',
        'image' => UploadedFile::fake()->image('service.'.$extension)->size(5120),
        'user_id' => $other->id,
        'image_path' => 'untrusted/path.jpg',
        'service_slug' => 'untrusted-slug',
        'password' => 'do-not-log',
        '_token' => 'do-not-log',
    ];
    if ($published) {
        $payload['is_published'] = true;
    }

    $response = $this->actingAs($user)->postJson(route('services.store'), $payload)
        ->assertCreated()->assertJsonPath('data.name', 'Web Design')
        ->assertJsonPath('data.service_slug', 'web-design')
        ->assertJsonPath('data.is_published', $published)
        ->assertJsonPath('data.user_id', $user->id);

    $service = services::findOrFail($response->json('data.id'));
    $this->assertDatabaseHas('services', [
        'id' => $service->id, 'description' => 'Websites for businesses.',
        'user_id' => $user->id, 'is_published' => $published,
    ]);
    expect($service->user->is($user))->toBeTrue();
    expect($service->image_path)->toStartWith('services/')->not->toBe('untrusted/path.jpg');
    Storage::disk('public')->assertExists($service->image_path);
    Log::shouldHaveReceived('info')->with('Service creation payload received.', Mockery::on(fn (array $context) => $context['payload']['name'] === $payload['name']
        && $context['payload']['description']['redacted'] === true
        && ! isset($context['image']['name']) && isset($context['image']['mime'], $context['image']['bytes'])
    ))->once();
    Log::shouldHaveReceived('info')->with('Service created.', ['service_id' => $service->id, 'user_id' => $user->id])->once();
})->with(['jpg', 'png', 'webp'])->with([false, true]);

test('descriptions of exactly 500 characters are accepted', function () {
    Storage::fake('public');
    $user = User::factory()->admin()->create();
    $description = str_repeat('a', 500);

    $this->actingAs($user)->postJson(route('services.store'), [
        'name' => 'Web Design', 'description' => $description,
        'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertCreated()->assertJsonPath('data.description', $description);

    $this->assertDatabaseHas('services', ['name' => 'Web Design', 'description' => $description]);
    Storage::disk('public')->assertExists(services::sole()->image_path);
});

test('guests receive 401 and cannot create services', function () {
    Storage::fake('public');

    $this->postJson(route('services.store'), [])->assertUnauthorized();

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('missing service fields return 422 and log validation errors', function () {
    Log::spy();
    Storage::fake('public');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->postJson(route('services.store'), [])
        ->assertUnprocessable()->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'description' => 'The description field is required.',
            'image' => 'The image field is required.',
        ]);

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    Log::shouldHaveReceived('warning')->with('Service creation validation failed.', Mockery::on(fn (array $context) => $context['user_id'] === $user->id && isset($context['errors']['name'])
    ))->once();
});

test('invalid service fields return 422 without storing files or records', function (string $field, Closure $value, string $error) {
    Storage::fake('public');
    $user = User::factory()->admin()->create();
    $payload = [
        'name' => 'Web Design', 'description' => 'Websites.',
        'image' => UploadedFile::fake()->image('service.jpg'),
        $field => $value(),
    ];

    $this->actingAs($user)->postJson(route('services.store'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors([$field => $error]);

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'long name' => ['name', fn () => str_repeat('a', 256), 'The name field must not be greater than 255 characters.'],
    'non-string name' => ['name', fn () => ['invalid'], 'The name field must be a string.'],
    'non-string description' => ['description', fn () => ['invalid'], 'The description field must be a string.'],
    'long description' => ['description', fn () => str_repeat('a', 501), 'The description field must not be greater than 500 characters.'],
    'invalid publication flag' => ['is_published', fn () => 'yes', 'The is published field must be true or false.'],
    'oversized image' => ['image', fn () => UploadedFile::fake()->image('large.jpg')->size(5121), 'The image field must not be greater than 5120 kilobytes.'],
    'text disguised as image' => ['image', function () {
        $file = UploadedFile::fake()->createWithContent('fake.jpg', 'not an image');

        return $file->mimeType((new File($file->getPathname()))->getMimeType());
    }, 'The image field must be an image.'],
    'unsupported image' => ['image', fn () => UploadedFile::fake()->image('service.gif'), 'The image field must be a file of type: jpg, jpeg, png, webp.'],
]);

test('names without slug characters return 422', function () {
    Storage::fake('public');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->postJson(route('services.store'), [
        'name' => '!!!', 'description' => 'Websites.', 'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['service_slug' => 'The service slug field is required.']);

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('duplicate names or generated slugs return 422', function (string $name, string $field) {
    Storage::fake('public');
    $existing = services::factory()->create(['name' => 'Web Design', 'service_slug' => 'web-design']);

    $this->actingAs($existing->user)->postJson(route('services.store'), [
        'name' => $name, 'description' => 'Websites.', 'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('services', 1);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([['Web Design', 'name'], ['Web--Design', 'service_slug']]);

test('database errors return 500 log the error and remove uploaded images', function () {
    Storage::fake('public');
    Exceptions::fake();
    Log::spy();
    $user = User::factory()->admin()->create();
    DB::statement("CREATE TRIGGER fail_service_insert BEFORE INSERT ON services BEGIN SELECT RAISE(ABORT, 'service insert failed'); END");

    $this->actingAs($user)->postJson(route('services.store'), [
        'name' => 'Web Design', 'description' => 'Websites.', 'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertInternalServerError();

    $this->assertDatabaseCount('services', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    Exceptions::assertReported(QueryException::class);
    Log::shouldHaveReceived('error')->with('Service creation failed.', Mockery::on(fn (array $context) => $context['user_id'] === $user->id && $context['exception'] instanceof Throwable))->once();
});

test('image storage errors return 500 without creating services', function () {
    Exceptions::fake();
    Log::spy();
    $user = User::factory()->admin()->create();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('putFileAs')->once()->andReturn(false);
    Storage::shouldReceive('disk')->with('public')->andReturn($disk);

    $this->actingAs($user)->postJson(route('services.store'), [
        'name' => 'Web Design', 'description' => 'Websites.', 'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertInternalServerError();

    $this->assertDatabaseCount('services', 0);
    Exceptions::assertReported(RuntimeException::class);
    Log::shouldHaveReceived('error')->with('Service creation failed.', Mockery::type('array'))->once();
});

test('cleanup failures are logged without replacing the original database error', function (bool $throws) {
    $storage = Storage::fake('public');
    Exceptions::fake();
    Log::spy();
    $user = User::factory()->admin()->create();
    DB::statement("CREATE TRIGGER fail_service_insert BEFORE INSERT ON services BEGIN SELECT RAISE(ABORT, 'service insert failed'); END");
    $disk = Mockery::mock($storage);
    $deletion = $disk->shouldReceive('delete')->once();
    if ($throws) {
        $deletion->andThrow(new RuntimeException('Cleanup failed.'));
    } else {
        $deletion->andReturn(false);
    }
    Storage::shouldReceive('disk')->with('public')->andReturn($disk);

    $this->actingAs($user)->postJson(route('services.store'), [
        'name' => 'Web Design', 'description' => 'Websites.', 'image' => UploadedFile::fake()->image('service.jpg'),
    ])->assertInternalServerError();

    $this->assertDatabaseCount('services', 0);
    expect($storage->allFiles('services'))->toHaveCount(1);
    Exceptions::assertReported(QueryException::class);
    Log::shouldHaveReceived('error')->with('Service image cleanup failed.', Mockery::on(fn (array $context) => $context['user_id'] === $user->id && $context['exception'] instanceof RuntimeException
    ))->once();
})->with([false, true]);
