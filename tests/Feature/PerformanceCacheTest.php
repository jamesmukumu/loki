<?php

use App\Models\contacts;
use App\Models\enquiries;
use App\Models\services;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('a warm dashboard avoids querying enquiries services and shared contacts', function (string $store) {
    config(['cache.default' => $store]);
    $user = User::factory()->admin()->create();
    enquiries::factory()->create();
    services::factory()->for($user)->create();
    contacts::factory()->create();

    DB::enableQueryLog();
    $this->actingAs($user)->get('/dashboard')->assertOk();
    $coldQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/\bfrom\s+[`"]?(enquiries|services)\b/i', $query['query']) === 1);
    expect($coldQueries)->toHaveCount(3);
    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/\bfrom\s+[`"]?contacts\b/i', $query['query']) === 1))->toHaveCount(1);
    DB::flushQueryLog();

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.total', 1)->where('stats.services', 1)->has('recentConsultations', 1));

    $warmQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/\bfrom\s+[`"]?(enquiries|services|contacts)\b/i', $query['query']) === 1);
    expect($warmQueries)->toBeEmpty();
    DB::disableQueryLog();
})->with(['array', 'database']);

test('committed enquiry changes immediately refresh dashboard totals and recent records', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.total', 0));

    $enquiry = DB::transaction(fn (): enquiries => enquiries::factory()->create());
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.total', 1)->where('stats.pending', 1)->where('recentConsultations.0.id', $enquiry->id));

    DB::transaction(function () use ($enquiry): void {
        $enquiry->is_resolved = true;
        $enquiry->save();
    });
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.pending', 0)->where('stats.resolved', 1)->where('recentConsultations.0.is_resolved', true));

    $enquiry->is_resolved = false;
    $enquiry->save();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.pending', 1)->where('stats.resolved', 0));

    $enquiry->delete();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.total', 0)->has('recentConsultations', 0));
});

test('service creation and deletion immediately refresh the cached service count', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.services', 0));
    $service = services::factory()->for($user)->create();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.services', 1));
    $service->delete();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.services', 0));
});

test('account deletion refreshes service totals after cascading service deletion', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->create();
    services::factory()->for($owner)->create();
    $this->actingAs($admin)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.services', 1));

    $owner->delete();

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.services', 0));
});

test('rolled back writes retain the committed dashboard cache', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get('/dashboard')->assertOk();
    $cached = Cache::get('dashboard:data:v1:'.now()->format('Y-m'));
    DB::beginTransaction();
    enquiries::factory()->create();
    services::factory()->for($user)->create();
    expect(Cache::get('dashboard:data:v1:'.now()->format('Y-m')))->toBe($cached);
    DB::rollBack();

    DB::enableQueryLog();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('stats.total', 0)->where('stats.services', 0)->has('recentConsultations', 0));
    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => preg_match('/\bfrom\s+[`"]?(enquiries|services)\b/i', $query['query']) === 1))->toBeEmpty();
    DB::disableQueryLog();
});

test('dashboard cache expires after thirty seconds for external database changes', function () {
    $this->freezeTime();
    $user = User::factory()->admin()->create();
    $enquiry = enquiries::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.pending', 1));
    DB::table('enquiries')->where('id', $enquiry->id)->update(['is_resolved' => true]);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.pending', 1));
    $this->travel(31)->seconds();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.pending', 0)->where('stats.resolved', 1));
});

test('monthly counts refresh at the month boundary before the cache expires', function () {
    $this->travelTo(now()->setDate(2026, 12, 31)->setTime(23, 59, 50));
    $user = User::factory()->admin()->create();
    enquiries::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.thisMonth', 1));
    $this->travel(11)->seconds();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.thisMonth', 0)->where('stats.total', 1));
});

test('the empty contact state is cached and committed contact changes refresh shared data', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('contactDetails', null)->where('contactSetupRequired', true));
    DB::enableQueryLog();
    $this->get('/dashboard')->assertOk();
    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'contacts')))->toBeEmpty();
    DB::disableQueryLog();

    $contact = DB::transaction(fn (): contacts => contacts::factory()->create(['email' => 'first@example.com']));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('contactDetails.email', 'first@example.com')->where('contactSetupRequired', false));
    $contact->email = 'updated@example.com';
    $contact->save();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('contactDetails.email', 'updated@example.com'));
    $contact->delete();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('contactDetails', null)->where('contactSetupRequired', true));
});

test('rolled back contact edits leave cached public details unchanged', function () {
    $user = User::factory()->admin()->create();
    $contact = contacts::factory()->create(['email' => 'original@example.com']);
    $this->actingAs($user)->get('/dashboard')->assertOk();
    DB::beginTransaction();
    $contact->email = 'uncommitted@example.com';
    $contact->save();
    expect(Cache::get('contacts:public:v1')['details']['email'])->toBe('original@example.com');
    DB::rollBack();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('contactDetails.email', 'original@example.com'));
});

test('shared contact data expires after five minutes for external database changes', function () {
    $this->freezeTime();
    $user = User::factory()->admin()->create();
    $contact = contacts::factory()->create(['email' => 'original@example.com']);
    $this->actingAs($user)->get('/dashboard')->assertOk();
    DB::table('contacts')->where('id', $contact->id)->update(['email' => 'external@example.com']);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('contactDetails.email', 'original@example.com'));
    $this->travel(301)->seconds();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('contactDetails.email', 'external@example.com'));
});
