<?php

namespace App;

use App\Models\contacts;

class AuditSanitizer
{
    public const MAX_EVENT_BYTES = 16384;

    public static function payload(array $input, ?string $route): array
    {
        $safe = [];
        $business = str_starts_with($route ?? '', 'services.') || str_starts_with($route ?? '', 'partners.');
        foreach (array_slice($input, 0, 30, true) as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-z_]{1,40}$/D', $key)) {
                continue;
            }
            if (preg_match('/password|token|secret|cookie|authorization|session|credential|api_key/i', $key)) {
                continue;
            }
            if ($business && in_array($key, ['name', 'slug', 'service_slug'], true) && is_string($value)) {
                $safe[$key] = self::text($value);
            } elseif (in_array($key, ['published', 'is_published', 'is_resolved', 'remember'], true) && in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                $safe[$key] = (bool) $value;
            } elseif ($business && $key === 'website_link') {
                $safe[$key] = self::url($value);
            } elseif ($key === 'social_media_accounts' && str_starts_with($route ?? '', 'contacts.') && is_array($value)) {
                $safe[$key] = array_map(fn ($account): array => is_array($account) ? [
                    'name' => self::redacted($account['name'] ?? null),
                    'link' => self::url($account['link'] ?? null),
                    'icon' => in_array($account['icon'] ?? null, contacts::SOCIAL_ICONS, true) ? $account['icon'] : '[redacted]',
                ] : ['redacted' => true], array_slice(array_values($value), 0, 20));
            } else {
                $safe[$key] = self::redacted($value);
            }
        }

        return $safe;
    }

    public static function text(string $value): string
    {
        return mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '', 0, 120);
    }

    public static function url(mixed $value): string
    {
        if (! is_string($value) || strlen($value) > 2048 || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return '[redacted]';
        }
        $parts = parse_url($value);
        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || ! isset($parts['host'])) {
            return '[redacted]';
        }

        // User-controlled paths may contain reset tokens or private identifiers.
        return self::text($parts['scheme'].'://'.$parts['host']);
    }

    private static function redacted(mixed $value): array
    {
        return ['redacted' => true, 'length' => is_string($value) ? min(mb_strlen($value), 100000) : null, 'count' => is_array($value) ? min(count($value), 1000) : null];
    }
}
