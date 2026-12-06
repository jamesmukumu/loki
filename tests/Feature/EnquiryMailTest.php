<?php

use App\Jobs\SendEnquiryConfirmation;
use App\Mail\Enquirymail;
use App\Models\enquiries;
use Illuminate\Support\Facades\Mail;

test('the job sends the confirmation to the submitter and copies James', function () {
    Mail::fake();
    $enquiry = enquiries::factory()->create();
    (new SendEnquiryConfirmation($enquiry))->handle();
    Mail::assertSent(Enquirymail::class, function ($mail) use ($enquiry) {
        return $mail->hasTo($enquiry->email)
            && $mail->hasCc('jamesmukumu03@gmail.com')
            && $mail->enquiry->is($enquiry)
            && $mail->envelope()->subject === 'We received your enquiry | Loki Technologies';
    });
    Mail::assertSentCount(1);
});

test('the confirmation renders schema fields and safely escapes the message', function () {
    $enquiry = enquiries::factory()->create([
        'name' => 'Jane Example', 'service_needed' => 'cloud_computing&hosting',
        'phone_number' => '+254 712 345 678', 'message' => "First line\n<script>alert('test')</script>",
    ]);
    $mail = new Enquirymail($enquiry);
    $mail->assertSeeInHtml('Thanks for reaching out, Jane Example.');
    $mail->assertSeeInHtml($enquiry->ref);
    $mail->assertSeeInHtml('Cloud computing & hosting');
    $mail->assertSeeInHtml('+254 712 345 678');
    $mail->assertDontSeeInHtml('<script>', false);
    $mail->assertSeeInHtml('&lt;script&gt;', false);
    $mail->assertSeeInHtml('mailto:hello@loki.technology', false);
});

test('mail failures propagate so the worker can retry', function () {
    $enquiry = enquiries::factory()->create();
    Mail::shouldReceive('to')->with($enquiry->email)->once()->andReturnSelf();
    Mail::shouldReceive('cc')->with('jamesmukumu03@gmail.com')->once()->andReturnSelf();
    Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP unavailable'));
    expect(fn () => (new SendEnquiryConfirmation($enquiry))->handle())
        ->toThrow(RuntimeException::class, 'SMTP unavailable');
});
