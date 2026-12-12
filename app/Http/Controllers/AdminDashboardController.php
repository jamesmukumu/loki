<?php

namespace App\Http\Controllers;

use App\Models\enquiries;
use App\Models\services;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'total' => enquiries::count(),
                'pending' => enquiries::where('is_resolved', false)->count(),
                'resolved' => enquiries::where('is_resolved', true)->count(),
                'thisMonth' => enquiries::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'services' => services::count(),
            ],
            'recentConsultations' => enquiries::query()
                ->select(['id', 'ref', 'name', 'email', 'service_needed', 'is_resolved', 'created_at'])
                ->latest()->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
