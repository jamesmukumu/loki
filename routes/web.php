<?php

use App\EnquiryService;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'enquiryServices' => EnquiryService::options(),
    ]);
});

Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard/contacts', [ContactsController::class, 'index'])->name('contacts.index');
    Route::post('/dashboard/contacts', [ContactsController::class, 'store'])->name('contacts.store');
    Route::patch('/dashboard/contacts', [ContactsController::class, 'update'])->name('contacts.update');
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
