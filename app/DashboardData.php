<?php

namespace App;

use App\Models\enquiries;
use App\Models\services;
use Illuminate\Support\Facades\Cache;

class DashboardData
{
    /** @return array{stats: array<string, int>, recentConsultations: array} */
    public static function get(): array
    {
        return Cache::remember(self::key(), 30, function (): array {
            $counts = enquiries::query()->toBase()
                ->selectRaw('COUNT(*) AS total')
                ->selectRaw('COALESCE(SUM(CASE WHEN is_resolved = ? THEN 1 ELSE 0 END), 0) AS pending', [false])
                ->selectRaw('COALESCE(SUM(CASE WHEN is_resolved = ? THEN 1 ELSE 0 END), 0) AS resolved', [true])
                ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS this_month', [now()->startOfMonth(), now()->endOfMonth()])
                ->first();

            return [
                'stats' => [
                    'total' => (int) $counts->total,
                    'pending' => (int) $counts->pending,
                    'resolved' => (int) $counts->resolved,
                    'thisMonth' => (int) $counts->this_month,
                    'services' => services::count(),
                ],
                'recentConsultations' => enquiries::query()
                    ->select(['id', 'ref', 'name', 'email', 'service_needed', 'is_resolved', 'created_at'])
                    ->latest()->orderByDesc('id')->limit(5)->get()->toArray(),
            ];
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::key());
    }

    private static function key(): string
    {
        return 'dashboard:data:v1:'.now()->format('Y-m');
    }
}
