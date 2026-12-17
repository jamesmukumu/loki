<?php

use App\Models\contacts;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot manage company contacts', function (string $method) {
    $this->{$method}('/dashboard/contacts')->assertRedirect(route('login'));
})->with(['get', 'post', 'patch']);

test('admins see setup state until contact details are created', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('contacts.index'))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Contacts/Edit')
        ->where('contact', null)->where('contactSetupRequired', true)
        ->has('socialIcons', 10));
});

test('admins create a singleton with ordered social accounts and server controlled ownership', function () {
    Log::spy();

    $user = User::factory()->admin()->create();
    $payload = contacts::factory()->make()->only(contacts::PUBLIC_FIELDS);
    $payload['social_media_accounts'] = [
        ['name' => 'Instagram', 'link' => 'https://instagram.com/company', 'icon' => 'instagram'],
        ['name' => 'LinkedIn', 'link' => 'https://linkedin.com/company/company', 'icon' => 'linkedin'],
    ];

    $this->actingAs($user)->post(route('contacts.store'), [...$payload, 'singleton_key' => 2, 'user_id' => 999])
        ->assertRedirect(route('contacts.index'))->assertSessionHas('success');

    $this->assertDatabaseCount('contacts', 1);
    $this->assertDatabaseHas('contacts', ['singleton_key' => 1, 'user_id' => $user->id]);
    $contact = contacts::sole();
    expect($contact->social_media_accounts)->toEqual($payload['social_media_accounts']);
    expect(array_column($contact->social_media_accounts, 'name'))->toBe(['Instagram', 'LinkedIn']);
    Log::shouldHaveReceived('info')->once()->with('contact.created contact_id='.$contact->getKey());
    $this->get(route('contacts.index'))->assertInertia(fn (Assert $page) => $page->where('contactSetupRequired', false));
});

test('duplicate creation does not overwrite existing company details', function () {
    $contact = contacts::factory()->create();
    $payload = contacts::factory()->make(['email' => 'replacement@example.com'])->only(contacts::PUBLIC_FIELDS);

    $this->actingAs(User::factory()->admin()->create())->post(route('contacts.store'), $payload)
        ->assertSessionHasErrors('contact');

    $this->assertDatabaseCount('contacts', 1);
    expect($contact->fresh()->email)->toBe($contact->email);
});

test('updates retain the same singleton row and allow removing social accounts', function () {
    Log::spy();

    $contact = contacts::factory()->create(['social_media_accounts' => [['name' => 'X', 'link' => 'https://x.com/company', 'icon' => 'x']]]);
    $payload = $contact->only(contacts::PUBLIC_FIELDS);
    $payload['email'] = 'updated@example.com';
    $payload['social_media_accounts'] = [];

    $this->actingAs(User::factory()->admin()->create())->patch(route('contacts.update'), $payload)
        ->assertRedirect(route('contacts.index'))->assertSessionHas('success');

    $this->assertDatabaseCount('contacts', 1);
    $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'email' => 'updated@example.com']);
    expect($contact->fresh()->social_media_accounts)->toBe([]);
    Log::shouldHaveReceived('info')->once()->with('contact.updated contact_id='.$contact->getKey());
});

test('updating missing contacts does not silently create them', function () {
    $payload = contacts::factory()->make()->only(contacts::PUBLIC_FIELDS);

    $this->actingAs(User::factory()->admin()->create())->patch(route('contacts.update'), $payload)->assertNotFound();

    $this->assertDatabaseCount('contacts', 0);
});

test('contact validation rejects invalid input without creating records', function (array $changes, string $field) {
    $payload = array_replace(contacts::factory()->make()->only(contacts::PUBLIC_FIELDS), $changes);

    $this->actingAs(User::factory()->admin()->create())->post(route('contacts.store'), $payload)->assertSessionHasErrors($field);

    $this->assertDatabaseCount('contacts', 0);
})->with([
    'missing phone' => [['primary_phone_number' => ''], 'primary_phone_number'],
    'unsafe phone' => [['primary_phone_number' => 'javascript:alert(1)'], 'primary_phone_number'],
    'invalid secondary phone' => [['secondary_phone_number' => 'invalid'], 'secondary_phone_number'],
    'invalid email' => [['email' => 'bad'], 'email'],
    'missing location' => [['office_location' => ''], 'office_location'],
    'invalid social shape' => [['social_media_accounts' => 'invalid'], 'social_media_accounts'],
    'missing social name' => [['social_media_accounts' => [['name' => '', 'link' => 'https://example.com', 'icon' => 'website']]], 'social_media_accounts.0.name'],
    'unsafe URL' => [['social_media_accounts' => [['name' => 'Example', 'link' => 'javascript:alert(1)', 'icon' => 'website']]], 'social_media_accounts.0.link'],
    'unknown icon' => [['social_media_accounts' => [['name' => 'Example', 'link' => 'https://example.com', 'icon' => '<svg>']]], 'social_media_accounts.0.icon'],
    'unexpected social field' => [['social_media_accounts' => [['name' => 'Example', 'link' => 'https://example.com', 'icon' => 'website', 'html' => '<script>']]], 'social_media_accounts.0'],
]);

test('invalid updates preserve saved contact information', function () {
    $contact = contacts::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->patch(route('contacts.update'), [
        ...$contact->only(contacts::PUBLIC_FIELDS), 'email' => 'invalid',
    ])->assertSessionHasErrors('email');

    expect($contact->fresh()->email)->toBe($contact->email);
});

test('the database rejects additional singleton rows', function () {
    contacts::factory()->create();

    expect(fn () => contacts::factory()->create())->toThrow(QueryException::class);
});

test('the database rejects alternative singleton keys on insert and update', function (string $operation) {
    if ($operation === 'insert') {
        expect(fn () => contacts::factory()->create(['singleton_key' => 2]))->toThrow(QueryException::class);
    } else {
        $contact = contacts::factory()->create();
        expect(fn () => DB::table('contacts')->where('id', $contact->id)->update(['singleton_key' => 2]))->toThrow(QueryException::class);
    }
})->with(['insert', 'update']);

test('public contact props exclude internal metadata', function () {
    $contact = contacts::factory()->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('contactDetails', $contact->only(contacts::PUBLIC_FIELDS))
        ->where('contactSetupRequired', false));
});

test('the public site remains available before contact setup', function () {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('contactDetails', null));
});

test('deleting the creator preserves company contacts and no contact deletion endpoint exists', function () {
    $user = User::factory()->admin()->create();
    $contact = contacts::factory()->create(['user_id' => $user->id]);
    $user->delete();

    $this->assertModelExists($contact);
    expect($contact->fresh()->user_id)->toBeNull();
    $this->actingAs(User::factory()->admin()->create())->delete('/dashboard/contacts')->assertMethodNotAllowed();
    $this->assertModelExists($contact);
});

test('saving unchanged contact details does not log an edit', function () {
    Log::spy();

    $contact = contacts::factory()->create(['social_media_accounts' => []]);

    $this->actingAs(User::factory()->admin()->create())->patch(route('contacts.update'), $contact->only(contacts::PUBLIC_FIELDS))
        ->assertRedirect(route('contacts.index'));

    Log::shouldNotHaveReceived('info');
});

test('contact history previews or emits only recoverable database timestamps', function () {
    Log::spy();

    $contact = contacts::factory()->create([
        'created_at' => '2026-12-11 19:00:00',
        'updated_at' => '2026-12-11 20:00:00',
    ]);
    $created = 'contact.history_created contact_id='.$contact->id.' saved_at=2026-12-11T19:00:00Z';
    $updated = 'contact.history_last_saved contact_id='.$contact->id.' saved_at=2026-12-11T20:00:00Z';

    $this->artisan('contacts:log-history')->expectsOutput($created)->expectsOutput($updated)->assertSuccessful();
    Log::shouldNotHaveReceived('info');

    $this->artisan('contacts:log-history --emit')->expectsOutput($created)->expectsOutput($updated)->assertSuccessful();
    Log::shouldHaveReceived('info', [$created])->once();
    Log::shouldHaveReceived('info', [$updated])->once();
});

test('contact history does not infer a past edit when timestamps match', function () {
    Log::spy();

    $contact = contacts::factory()->create([
        'created_at' => '2026-12-11 19:00:00',
        'updated_at' => '2026-12-11 19:00:00',
    ]);

    $this->artisan('contacts:log-history --emit')
        ->expectsOutput('contact.history_created contact_id='.$contact->id.' saved_at=2026-12-11T19:00:00Z')
        ->assertSuccessful();

    Log::shouldHaveReceived('info')->once();
});
