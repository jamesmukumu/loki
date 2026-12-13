<?php

use App\EnquiryService;
use App\Models\enquiries;
use App\Models\services;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests must log in before accessing the admin pages or changing status', function () {
    $enquiry = enquiries::factory()->create();
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/dashboard/consultations')->assertRedirect('/login');
    $this->get('/dashboard/consultations/'.$enquiry->id)->assertRedirect('/login');
    $this->patch('/dashboard/consultations/'.$enquiry->id.'/status', ['is_resolved' => true])->assertRedirect('/login');
    $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'is_resolved' => false]);
});

test('unverified admins can see accurate dashboard totals and recent consultations', function () {
    $this->travelTo(now()->setDate(2026, 12, 8)->startOfDay());
    $user = User::factory()->admin()->unverified()->create();
    services::factory()->for($user)->create();
    services::factory()->for($user)->create(['is_published' => true]);
    enquiries::factory()->create(['created_at' => now()->subMonth(), 'is_resolved' => true]);
    enquiries::factory()->count(2)->create(['created_at' => now()->subDay()]);
    $recent = enquiries::factory()->create(['created_at' => now()]);
    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')->where('stats.total', 4)->where('stats.pending', 3)
        ->where('stats.resolved', 1)->where('stats.thisMonth', 3)->where('stats.services', 2)
        ->has('recentConsultations', 4)->where('recentConsultations.0.id', $recent->id));
});

test('consultations are paginated newest first', function () {
    $user = User::factory()->admin()->create();
    enquiries::factory()->count(11)->create(['created_at' => now()->subDay()]);
    $newest = enquiries::factory()->create(['created_at' => now()]);
    $this->actingAs($user)->get('/dashboard/consultations')->assertInertia(fn (Assert $page) => $page
        ->component('Consultations/Index')->has('consultations.data', 10)
        ->where('consultations.total', 12)->where('consultations.data.0.id', $newest->id));
    $this->get('/dashboard/consultations?page=2')->assertInertia(fn (Assert $page) => $page->has('consultations.data', 2));
});

test('consultations support combined search status and service filters', function () {
    $user = User::factory()->admin()->create();
    $match = enquiries::factory()->create(['name' => 'Acme Team', 'service_needed' => EnquiryService::WebDevelopment]);
    enquiries::factory()->create(['name' => 'Acme Resolved', 'service_needed' => EnquiryService::WebDevelopment, 'is_resolved' => true]);
    enquiries::factory()->create(['name' => 'Acme Mobile', 'service_needed' => EnquiryService::MobileDevelopment]);
    $this->actingAs($user)->get('/dashboard/consultations?'.http_build_query([
        'search' => 'acme', 'status' => 'pending', 'service' => EnquiryService::WebDevelopment->value,
    ]))->assertInertia(fn (Assert $page) => $page->has('consultations.data', 1)->where('consultations.data.0.id', $match->id));
});

test('consultations can be searched by email and full reference without losing precision', function () {
    $user = User::factory()->admin()->create();
    $enquiry = enquiries::factory()->create(['email' => 'specific@example.com']);
    foreach (['specific@example.com', $enquiry->ref] as $search) {
        $this->actingAs($user)->get('/dashboard/consultations?'.http_build_query(['search' => $search]))
            ->assertInertia(fn (Assert $page) => $page->has('consultations.data', 1)->where('consultations.data.0.ref', $enquiry->ref));
    }
});

test('unknown filters are rejected and searches cannot inject SQL', function () {
    $user = User::factory()->admin()->create();
    enquiries::factory()->create();
    $this->actingAs($user)->get('/dashboard/consultations?status=invalid&service=invalid')->assertSessionHasErrors(['status', 'service']);
    $this->get('/dashboard/consultations?'.http_build_query(['search' => str_repeat('a', 256)]))->assertSessionHasErrors('search');
    $this->get('/dashboard/consultations?'.http_build_query(['search' => "' OR 1=1 --"]))
        ->assertInertia(fn (Assert $page) => $page->has('consultations.data', 0));
});

test('consultation details include the complete message and contact information', function () {
    $user = User::factory()->admin()->create();
    $enquiry = enquiries::factory()->create(['message' => "<script>alert('hello')</script>\n".str_repeat('Project details ', 500)]);
    $this->actingAs($user)->get('/dashboard/consultations/'.$enquiry->id)->assertInertia(fn (Assert $page) => $page
        ->component('Consultations/Show')->where('consultation.message', $enquiry->message)
        ->where('consultation.phone_number', $enquiry->phone_number)->where('consultation.email', $enquiry->email));
    $this->get('/dashboard/consultations/999999')->assertNotFound();
});

test('consultations can be resolved and reopened with updated dashboard counts', function () {
    $user = User::factory()->admin()->unverified()->create();
    $enquiry = enquiries::factory()->create();
    $url = '/dashboard/consultations/'.$enquiry->id;
    $this->actingAs($user)->from($url)->patch($url.'/status', ['is_resolved' => true])
        ->assertRedirect($url)->assertSessionHas('success', 'Enquiry marked as resolved.');
    $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'is_resolved' => true]);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.pending', 0)->where('stats.resolved', 1));
    $this->from($url)->patch($url.'/status', ['is_resolved' => false])->assertRedirect($url);
    $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'is_resolved' => false]);
});

test('invalid or missing consultation statuses do not change the record', function () {
    $user = User::factory()->admin()->create();
    $enquiry = enquiries::factory()->create();
    $url = '/dashboard/consultations/'.$enquiry->id.'/status';
    $this->actingAs($user)->patch($url, [])->assertSessionHasErrors('is_resolved');
    $this->patch($url, ['is_resolved' => 'resolved'])->assertSessionHasErrors('is_resolved');
    $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'is_resolved' => false]);
});
