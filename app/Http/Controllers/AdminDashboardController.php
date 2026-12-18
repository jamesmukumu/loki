<?php

namespace App\Http\Controllers;

use App\DashboardData;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', DashboardData::get());
    }
}
