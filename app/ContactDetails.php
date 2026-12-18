<?php

namespace App;

use App\Models\contacts;
use Illuminate\Support\Facades\Cache;

class ContactDetails
{
    /** @return array<string, mixed>|null */
    public static function get(): ?array
    {
        $cached = Cache::remember('contacts:public:v1', 300, fn (): array => [
            'details' => contacts::query()->first()?->only(contacts::PUBLIC_FIELDS),
        ]);

        return $cached['details'];
    }

    public static function forget(): void
    {
        Cache::forget('contacts:public:v1');
    }
}
