<?php

namespace App\Models;

use App\DashboardData;
use App\EnquiryService;
use Database\Factories\EnquiriesFactory;
use Godruoyi\Snowflake\Snowflake;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class enquiries extends Model
{
    /** @use HasFactory<EnquiriesFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'phone_number', 'service_needed', 'message'];

    protected $attributes = ['is_resolved' => false];

    protected function casts(): array
    {
        return ['ref' => 'string', 'is_resolved' => 'boolean', 'service_needed' => EnquiryService::class];
    }

    protected static function booted(): void
    {
        static::creating(function (self $enquiry): void {
            $enquiry->ref = app(Snowflake::class)->id();
        });
        static::saved(fn (self $enquiry) => $enquiry->getConnection()->afterCommit(fn () => DashboardData::forget()));
        static::deleted(fn (self $enquiry) => $enquiry->getConnection()->afterCommit(fn () => DashboardData::forget()));
    }

    protected static function newFactory(): EnquiriesFactory
    {
        return EnquiriesFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
