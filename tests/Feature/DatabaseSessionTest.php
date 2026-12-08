<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

test('database sessions persist login across requests and are invalidated on logout', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();
    $user = User::factory()->create();
    $this->get('/login')->assertOk();
    $guestSessionId = session()->getId();

    $this->withCookie(config('session.cookie'), $guestSessionId)
        ->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    $sessionId = session()->getId();
    expect($sessionId)->not->toBe($guestSessionId);
    $this->assertDatabaseHas('sessions', ['id' => $sessionId, 'user_id' => $user->id]);
    $this->assertDatabaseMissing('sessions', ['id' => $guestSessionId]);

    Auth::guard('web')->forgetUser();
    session()->flush();
    $this->withCookie(config('session.cookie'), $sessionId)->get('/dashboard')->assertOk();
    $this->assertAuthenticatedAs($user);
    $this->withCookie(config('session.cookie'), $sessionId)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

test('registration creates a database backed authenticated session without elevating roles', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();
    $this->get('/register');
    $guestSessionId = session()->getId();
    $this->withCookie(config('session.cookie'), $guestSessionId)->post('/register', [
        'name' => 'Workspace User', 'email' => 'workspace@example.com',
        'password' => 'password', 'password_confirmation' => 'password',
        'role' => 'super_admin', 'is_admin' => true,
    ])->assertRedirect('/dashboard')->assertSessionHasNoErrors();
    $user = User::where('email', 'workspace@example.com')->firstOrFail();
    expect(session()->getId())->not->toBe($guestSessionId);
    $this->assertDatabaseHas('sessions', ['id' => session()->getId(), 'user_id' => $user->id]);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'user', 'is_admin' => false]);
});
