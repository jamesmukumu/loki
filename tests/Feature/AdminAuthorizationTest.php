<?php

use App\Models\contacts;
use App\Models\enquiries;
use App\Models\partners;
use App\Models\services;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('all workspace endpoints refuse guests and non admins without changing data or files', function (string $identity) {
    Storage::fake('public');
    $owner = User::factory()->admin()->create();
    $partner = partners::factory()->for($owner)->create();
    $service = services::factory()->for($owner)->create();
    $enquiry = enquiries::factory()->create();
    contacts::factory()->create();
    if ($identity === 'non-admin') {
        $this->actingAs(User::factory()->create());
    }
    $snapshots = collect(['partners', 'services', 'enquiries', 'contacts', 'users'])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->orderBy('id')->get()->toJson()]);

    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route): bool => preg_match('#^(dashboard|profile)(/|$)#', $route->uri()) === 1);
    expect($routes->count())->toBeGreaterThan(20);
    foreach ($routes as $route) {
        $uri = str_replace(['{partner}', '{service}', '{enquiry}'], [$partner->id, $service->id, $enquiry->id], $route->uri());
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $response = $this->call($method, '/'.$uri, ['is_admin' => true, 'role' => 'super_admin', 'published' => true, 'is_resolved' => true]);
            if ($identity === 'guest') {
                $response->assertRedirect(route('login'));
            } else {
                $response->assertForbidden();
            }
        }
    }

    foreach ($snapshots as $table => $snapshot) {
        expect(DB::table($table)->orderBy('id')->get()->toJson())->toBe($snapshot);
    }
    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with(['guest', 'non-admin']);

test('unauthenticated JSON requests receive 401 for every workspace endpoint', function () {
    $partner = partners::factory()->create();
    $service = services::factory()->create();
    $enquiry = enquiries::factory()->create();
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route): bool => preg_match('#^(dashboard|profile)(/|$)#', $route->uri()) === 1);

    foreach ($routes as $route) {
        $uri = str_replace(['{partner}', '{service}', '{enquiry}'], [$partner->id, $service->id, $enquiry->id], $route->uri());
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $this->json($method, '/'.$uri)->assertUnauthorized();
        }
    }
});

test('non admins cannot log in even when they submit admin role fields', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password', 'is_admin' => true, 'role' => 'super_admin'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($user->fresh()->is_admin)->toBeFalse();
});

test('new accounts default to no admin access and role names cannot bypass the gate', function () {
    $user = User::factory()->create(['role' => 'super_admin']);

    expect($user->fresh()->is_admin)->toBeFalse();
    expect(Gate::forUser($user)->allows('access-admin'))->toBeFalse();
    $this->actingAs($user)->get('/dashboard')->assertForbidden();
});

test('the one time migration preserves existing accounts but does not promote future ones', function () {
    $existing = User::factory()->create(['email' => 'jamesmukumu03@gmail.com']);
    $another = User::factory()->create();
    $migration = require database_path('migrations/2026_12_13_092440_grant_existing_users_admin_access.php');

    $migration->up();

    expect($existing->fresh()->is_admin)->toBeTrue();
    expect($another->fresh()->is_admin)->toBeTrue();
    expect(User::factory()->create()->fresh()->is_admin)->toBeFalse();
});

test('revoked sessions cannot access the workspace but can still log out', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();
    $user = User::factory()->admin()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $sessionId = session()->getId();
    DB::table('users')->where('id', $user->id)->update(['is_admin' => false]);
    Auth::guard('web')->forgetUser();

    $this->withCookie(config('session.cookie'), $sessionId)->get('/dashboard')->assertForbidden();
    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

test('admins cannot promote accounts through profile or registration requests', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch('/profile', ['name' => $admin->name, 'email' => $admin->email, 'is_admin' => false, 'role' => 'super_admin'])
        ->assertRedirect(route('profile.edit'));

    expect($admin->fresh()->is_admin)->toBeTrue();
    expect($admin->fresh()->role)->toBe('admin');
    $this->post('/register', ['is_admin' => true, 'role' => 'super_admin'])->assertNotFound();
    $this->assertDatabaseCount('users', 1);
});

test('non admins receive no workspace setup prompt on public pages', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('contactSetupRequired', false)->where('canRegister', false));
});
