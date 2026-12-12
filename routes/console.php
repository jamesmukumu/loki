<?php

use App\Models\contacts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('contacts:log-history {--emit : Write the recovered timestamps to the Laravel log}', function () {
    $contact = contacts::query()->where('singleton_key', 1)->first(['id', 'created_at', 'updated_at']);

    if ($contact === null) {
        $this->info('No contact history available.');

        return;
    }

    $timestamps = ['history_created' => $contact->created_at];
    if ($contact->updated_at !== null && $contact->created_at !== null && $contact->updated_at->gt($contact->created_at)) {
        $timestamps['history_last_saved'] = $contact->updated_at;
    }

    foreach ($timestamps as $event => $timestamp) {
        if ($timestamp === null) {
            continue;
        }

        $line = sprintf(
            'contact.%s contact_id=%s saved_at=%s',
            $event,
            $contact->getKey(),
            $timestamp->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
        );

        if ($this->option('emit')) {
            Log::info($line);
        }

        $this->line($line);
    }
})->purpose('Preview or log the contact creation and latest save timestamps; run with --emit once');
