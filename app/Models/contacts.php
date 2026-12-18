<?php

namespace App\Models;

use App\ContactDetails;
use Database\Factories\ContactsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class contacts extends Model
{
    /** @use HasFactory<ContactsFactory> */
    use HasFactory;

    public const PUBLIC_FIELDS = ['primary_phone_number', 'secondary_phone_number', 'email', 'office_location', 'social_media_accounts'];

    public const SOCIAL_ICONS = ['facebook', 'instagram', 'youtube', 'linkedin', 'x', 'tiktok', 'whatsapp', 'telegram', 'github', 'website'];

    protected $fillable = self::PUBLIC_FIELDS;

    protected static function booted(): void
    {
        static::saved(fn (self $contact) => $contact->getConnection()->afterCommit(fn () => ContactDetails::forget()));
        static::deleted(fn (self $contact) => $contact->getConnection()->afterCommit(fn () => ContactDetails::forget()));
    }

    protected static function newFactory(): ContactsFactory
    {
        return ContactsFactory::new();
    }

    protected function casts(): array
    {
        return ['social_media_accounts' => 'array'];
    }
}
