<?php

use App\EnquiryService;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\ServicesController;
use App\Models\services;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'enquiryServices' => EnquiryService::options(),
        'services' => services::query()->where('is_published', true)
            ->select(['id', 'name', 'description', 'image_path'])->orderBy('id')->get()
            ->map(fn (services $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'image_url' => Storage::disk('public')->url($service->image_path),
            ]),
    ]);
});

Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard/contacts', [ContactsController::class, 'index'])->name('contacts.index');
    Route::post('/dashboard/contacts', [ContactsController::class, 'store'])->name('contacts.store');
    Route::patch('/dashboard/contacts', [ContactsController::class, 'update'])->name('contacts.update');
    Route::get('/dashboard/services', [ServicesController::class, 'index'])->name('services.index');
    Route::post('/dashboard/services', [ServicesController::class, 'store'])->name('services.store');
    Route::get('/dashboard/services/create', [ServicesController::class, 'create'])->name('services.create');
    Route::get('/dashboard/services/{service}/edit', [ServicesController::class, 'edit'])->name('services.edit');
    Route::patch('/dashboard/services/{service}', [ServicesController::class, 'update'])->name('services.update');
    Route::patch('/dashboard/services/{service}/publication', [ServicesController::class, 'publication'])->name('services.publication');
    Route::delete('/dashboard/services/{service}', [ServicesController::class, 'destroy'])->name('services.destroy');
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/dashboard/consultations', [ConsultationController::class, 'index'])->name('consultations.index');
    Route::get('/dashboard/consultations/{enquiry}', [ConsultationController::class, 'show'])->name('consultations.show');
    Route::patch('/dashboard/consultations/{enquiry}/status', [ConsultationController::class, 'update'])->name('consultations.status');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/photo', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo.store');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
