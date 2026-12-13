<?php

namespace App\Models;

use Database\Factories\PartnersFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class partners extends Model
{
    /** @use HasFactory<PartnersFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'website_link', 'contact_email', 'contact_phone'];

    protected $attributes = ['published' => false];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    protected static function newFactory(): PartnersFactory
    {
        return PartnersFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
