<?php

use App\EnquiryService;
use App\Jobs\SendEnquiryConfirmation;
use App\Mail\Enquirymail;
use App\Models\enquiries;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

function enquiryPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Jane Example',
        'email' => 'jane@example.com',
        'phone_number' => '+254 712 345 678',
        'service_needed' => 'custom_software',
        'message' => 'I would like a platform for my business.',
    ], $overrides);
}

test('guests can submit each supported service and queue a confirmation', function (string $service) {
    Queue::fake([SendEnquiryConfirmation::class]);

    $response = $this->post(route('enquiries.store'), enquiryPayload(['service_needed' => $service]));

    $enquiry = enquiries::sole();
    $response->assertRedirect('/#contact')->assertSessionHas('enquiryReference', $enquiry->ref);
    expect($enquiry->service_needed->value)->toBe($service);
    expect($enquiry->phone_number)->toBe('+254 712 345 678');
    expect($enquiry->user_id)->toBeNull();
    expect($enquiry->is_resolved)->toBeFalse();
    expect($enquiry->ref)->toBeString();
    expect((int) $enquiry->ref)->toBeGreaterThan(2147483647);
    Queue::assertPushed(SendEnquiryConfirmation::class, fn ($job) => $job->enquiry->is($enquiry));
    Queue::assertPushed(SendEnquiryConfirmation::class, 1);
})->with(array_map(fn ($service) => [$service->value], EnquiryService::cases()));

test('all public enquiry fields are required', function () {
    Queue::fake();
    $this->post(route('enquiries.store'), [])->assertSessionHasErrors([
        'name', 'email', 'phone_number', 'service_needed', 'message',
    ]);
    expect(enquiries::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('invalid enquiries are rejected without saving or queueing', function (string $field, mixed $value) {
    Queue::fake();
    $this->post(route('enquiries.store'), enquiryPayload([$field => $value]))->assertSessionHasErrors($field);
    expect(enquiries::count())->toBe(0);
    Queue::assertNothingPushed();
})->with([
    ['email', 'invalid'], ['service_needed', 'website'],
    ['name', str_repeat('a', 256)], ['email', str_repeat('a', 250).'@example.com'],
    ['phone_number', str_repeat('1', 256)], ['message', str_repeat('a', 10001)],
    ['name', '   '], ['phone_number', ['invalid']],
]);

test('ownership and internal fields are set by the server', function () {
    Queue::fake([SendEnquiryConfirmation::class]);
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->post(route('enquiries.store'), enquiryPayload([
        'user_id' => 999, 'ref' => '123', 'is_resolved' => true, 'name' => '  Jane Example  ',
    ]))->assertRedirect('/#contact');
    $enquiry = enquiries::sole();
    expect($enquiry->user_id)->toBe($user->id);
    expect($enquiry->is_resolved)->toBeFalse();
    expect($enquiry->ref)->not->toBe('123');
    expect($enquiry->name)->toBe('Jane Example');
});

test('references are unique and serialize without losing precision', function () {
    $first = enquiries::factory()->create();
    $second = enquiries::factory()->create();
    expect($first->ref)->not->toBe($second->ref);
    expect($first->fresh()->toArray()['ref'])->toBe($first->ref);
});

test('saving and queue insertion succeed together with the database queue', function () {
    Mail::fake();
    $this->post(route('enquiries.store'), enquiryPayload())->assertRedirect('/#contact');
    expect(enquiries::count())->toBe(1);
    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--queue' => 'default'])
        ->assertSuccessful();
    $this->assertDatabaseCount('jobs', 0);
    Mail::assertSent(Enquirymail::class, 1);
});

test('the home page supplies service choices and a precise flashed reference', function () {
    $this->withSession(['enquiryReference' => '1234567890123456789'])
        ->get('/')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('enquiryServices', 7)
            ->where('enquiryServices.0.value', 'web development')
            ->where('flash.enquiryReference', '1234567890123456789'));
});

test('queue insertion failures roll back the enquiry', function () {
    Queue::shouldReceive('connection')->with('database')->once()->andReturnSelf();
    Queue::shouldReceive('push')->once()->andThrow(new RuntimeException('Queue unavailable'));
    $this->post(route('enquiries.store'), enquiryPayload())->assertServerError();
    expect(enquiries::count())->toBe(0);
});
