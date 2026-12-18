<?php

namespace App\Models;

use App\DashboardData;
use Database\Factories\ServicesFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class services extends Model
{
    /** @use HasFactory<ServicesFactory> */
    use HasFactory;

    protected $fillable = ['name', 'service_slug', 'image_path', 'description', 'is_published', 'user_id'];

    protected $attributes = ['is_published' => false];

    protected static function booted(): void
    {
        static::created(fn (self $service) => $service->getConnection()->afterCommit(fn () => DashboardData::forget()));
        static::deleted(fn (self $service) => $service->getConnection()->afterCommit(fn () => DashboardData::forget()));
    }

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    protected static function newFactory(): ServicesFactory
    {
        return ServicesFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
