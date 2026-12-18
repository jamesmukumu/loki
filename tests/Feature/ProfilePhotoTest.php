<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('admins can upload JPG and PNG profile pictures up to 2 MB into private storage', function (string $extension) {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->admin()->create(['is_admin' => true, 'role' => 'admin']);
    $photo = UploadedFile::fake()->image('profile.'.$extension)->size(2048);

    $this->actingAs($user)->post(route('profile.photo.store'), ['profile_photo' => $photo])
        ->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success', 'Profile picture updated.');

    $path = $user->fresh()->profile_photo;
    expect($path)->toStartWith('profilephotos/');
    Storage::disk('local')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'profile_photo' => $path]);
    $this->get('/profile')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.profile_photo_url', route('profile.photo.show', ['u' => $user->id, 'v' => hash('sha256', $path)])));
})->with(['jpg', 'jpeg', 'png']);

test('uploading a replacement removes the previous photo', function () {
    Storage::fake('local');
    Storage::disk('local')->put('profilephotos/previous.png', 'previous image');
    $user = User::factory()->admin()->create(['profile_photo' => 'profilephotos/previous.png']);

    $this->actingAs($user)->post(route('profile.photo.store'), [
        'profile_photo' => UploadedFile::fake()->image('replacement.png'),
        'user_id' => 999,
    ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

    Storage::disk('local')->assertMissing('profilephotos/previous.png');
    Storage::disk('local')->assertExists($user->fresh()->profile_photo);
    expect(Storage::disk('local')->allFiles('profilephotos'))->toHaveCount(1);
});

test('oversized pictures are rejected without replacing the existing picture', function () {
    Storage::fake('local');
    Storage::disk('local')->put('profilephotos/previous.png', 'previous image');
    $user = User::factory()->admin()->create(['profile_photo' => 'profilephotos/previous.png']);

    $this->actingAs($user)->post(route('profile.photo.store'), [
        'profile_photo' => UploadedFile::fake()->image('oversized.jpg')->size(2049),
    ])->assertSessionHasErrors(['profile_photo' => 'The profile picture must not be larger than 2 MB.']);

    $this->assertDatabaseHas('users', ['id' => $user->id, 'profile_photo' => 'profilephotos/previous.png']);
    Storage::disk('local')->assertExists('profilephotos/previous.png');
    expect(Storage::disk('local')->allFiles('profilephotos'))->toHaveCount(1);
});

test('unsupported files and invalid image content are rejected', function (string $kind) {
    Storage::fake('local');
    $user = User::factory()->admin()->create();
    $sourcePhoto = match ($kind) {
        'gif' => UploadedFile::fake()->image('animation.gif'),
        'svg' => UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>'),
        'text' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
        'fake jpg' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "not an image";'),
        'wrong extension' => UploadedFile::fake()->createWithContent('photo.gif', UploadedFile::fake()->image('valid.png')->getContent()),
    };
    $photo = new UploadedFile($sourcePhoto->getPathname(), $sourcePhoto->getClientOriginalName(), null, null, true);

    $this->actingAs($user)->post(route('profile.photo.store'), ['profile_photo' => $photo])
        ->assertSessionHasErrors('profile_photo');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'profile_photo' => null]);
    expect(Storage::disk('local')->allFiles('profilephotos'))->toBeEmpty();
})->with(['gif', 'svg', 'text', 'fake jpg', 'wrong extension']);

test('a profile picture is required for the upload endpoint', function () {
    Storage::fake('local');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->post(route('profile.photo.store'), [])
        ->assertSessionHasErrors(['profile_photo' => 'Choose a profile picture to upload.']);

    expect(Storage::disk('local')->allFiles('profilephotos'))->toBeEmpty();
});

test('guests cannot upload or retrieve private profile photos', function () {
    Storage::fake('local');

    $this->post(route('profile.photo.store'), [
        'profile_photo' => UploadedFile::fake()->image('guest.png'),
    ])->assertRedirect('/login');
    $this->get(route('profile.photo.show'))->assertRedirect('/login');
    expect(Storage::disk('local')->allFiles('profilephotos'))->toBeEmpty();
});

test('the photo route serves only the signed in users image with private cache headers', function () {
    Storage::fake('local');
    $photo = UploadedFile::fake()->image('avatar.png');
    $bytes = file_get_contents($photo->getPathname());
    $path = $photo->store('profilephotos', 'local');
    $user = User::factory()->admin()->create(['profile_photo' => $path]);
    $other = User::factory()->admin()->create(['profile_photo' => 'profilephotos/other.png']);
    Storage::disk('local')->put($other->profile_photo, 'another photo');

    $this->actingAs($user)->get(route('profile.photo.show', ['user_id' => $other->id, 'path' => $other->profile_photo]))
        ->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Cache-Control', 'max-age=300, must-revalidate, private')
        ->assertHeader('Vary', 'Cookie')
        ->assertHeader('ETag')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertStreamedContent($bytes);
});

test('unchanged private photos return 304 while replacements get a new URL and ETag', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('original.png')->store('profilephotos', 'local');
    $user = User::factory()->admin()->create(['profile_photo' => $path]);
    $url = route('profile.photo.show', ['u' => $user->id, 'v' => hash('sha256', $path)]);
    $original = $this->actingAs($user)->get($url)->assertOk();
    $etag = $original->headers->get('ETag');

    $this->withHeader('If-None-Match', $etag)->get($url)->assertStatus(304)
        ->assertHeader('Cache-Control', 'max-age=300, must-revalidate, private')
        ->assertHeader('ETag', $etag)->assertStreamedContent('');

    $this->post(route('profile.photo.store'), [
        'profile_photo' => UploadedFile::fake()->image('replacement.png'),
    ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
    $newPath = $user->fresh()->profile_photo;
    $newUrl = route('profile.photo.show', ['u' => $user->id, 'v' => hash('sha256', $newPath)]);

    expect($newUrl)->not->toBe($url);
    $replacement = $this->get($newUrl)->assertOk();
    expect($replacement->headers->get('ETag'))->not->toBe($etag);
    $this->get($url)->assertNotFound()->assertHeader('Cache-Control', 'no-store, private');
});

test('photo validators cannot expose cached images after logout or account switching', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('first.png')->store('profilephotos', 'local');
    $user = User::factory()->admin()->create(['profile_photo' => $path]);
    $otherPath = UploadedFile::fake()->image('second.png')->store('profilephotos', 'local');
    $other = User::factory()->admin()->create(['profile_photo' => $otherPath]);
    $url = route('profile.photo.show', ['u' => $user->id, 'v' => hash('sha256', $path)]);
    $etag = $this->actingAs($user)->get($url)->assertOk()->headers->get('ETag');

    $this->actingAs($other)->withHeader('If-None-Match', $etag)->get($url)
        ->assertNotFound()->assertHeader('Cache-Control', 'no-store, private');
    $this->post('/logout')->assertRedirect('/');
    $this->get($url)->assertRedirect('/login')->assertHeader('Cache-Control', 'no-store, private');
});

test('users without a stored image get 404 and an initials fallback', function () {
    Storage::fake('local');
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->get(route('profile.photo.show'))->assertNotFound()
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->get('/profile')->assertInertia(fn (Assert $page) => $page->where('auth.user.profile_photo_url', null));
});

test('missing stored photo files return 404', function () {
    Storage::fake('local');
    $user = User::factory()->admin()->create(['profile_photo' => 'profilephotos/missing.png']);

    $this->actingAs($user)->get(route('profile.photo.show'))->assertNotFound();
});

test('deleting an account also removes its private profile picture', function () {
    Storage::fake('local');
    $path = 'profilephotos/deleted.png';
    Storage::disk('local')->put($path, 'old image');
    $user = User::factory()->admin()->create(['profile_photo' => $path]);

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

    Storage::disk('local')->assertMissing($path);
    $this->assertModelMissing($user);
});
