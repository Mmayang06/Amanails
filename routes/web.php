<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\TerapisController;
use Illuminate\Support\Facades\Route;

// Buyer Flow
Route::get('/', [BuyerController::class, 'katalog'])->name('home');
Route::get('/katalog', [BuyerController::class, 'katalog'])->name('katalog');
Route::get('/jadwal', [BuyerController::class, 'jadwal'])->name('jadwal');
Route::get('/jadwal/availability', [BuyerController::class, 'availability'])->name('jadwal.availability');
Route::get('/booking', [BuyerController::class, 'jadwal'])->name('booking');
Route::post('/booking', [BuyerController::class, 'storeBooking'])->name('booking.store');
Route::post('/midtrans/webhook', [MidtransController::class, 'webhook'])->name('midtrans.webhook');
Route::post('/midtrans/charge/{appointment}', [MidtransController::class, 'charge'])->name('midtrans.charge');
Route::get('/midtrans/status/{appointment}', [MidtransController::class, 'status'])->name('midtrans.status');
Route::get('/bantuan', [BuyerController::class, 'bantuan'])->name('bantuan');
Route::get('/profile', [BuyerController::class, 'profile'])->middleware('auth')->name('buyer.profile');
Route::patch('/profile', [BuyerController::class, 'updateProfile'])->middleware('auth')->name('buyer.profile.update');

// Halaman Template Asli (Menu Lengkap & Showcase)
Route::get('/services', [BuyerController::class, 'services'])->name('services');

// Auth Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Terapis / Nail Artist Portal Routes
Route::get('/terapis/dashboard', [TerapisController::class, 'dashboard'])->name('terapis.dashboard');
Route::get('/terapis/karya', [TerapisController::class, 'karya'])->name('terapis.karya');
Route::post('/terapis/karya', [TerapisController::class, 'storeKarya'])->name('terapis.karya.store');
Route::put('/terapis/karya/{service}', [TerapisController::class, 'updateKarya'])->name('terapis.karya.update');
Route::delete('/terapis/karya/{service}', [TerapisController::class, 'destroyKarya'])->name('terapis.karya.destroy');
Route::get('/terapis/cuti', [TerapisController::class, 'cuti'])->name('terapis.cuti');
Route::post('/terapis/cuti', [TerapisController::class, 'storeCuti'])->name('terapis.cuti.store');

// Appointment & Kasir Hari-H API (Terapis & Admin)
Route::post('/appointments/{appointment}/addons', [TerapisController::class, 'addAddon'])->name('appointments.addons.store');
Route::delete('/appointments/{appointment}/addons/{item}', [TerapisController::class, 'removeAddon'])->name('appointments.addons.destroy');
Route::patch('/appointments/{appointment}/start', [TerapisController::class, 'startAppointment'])->name('appointments.start');
Route::patch('/appointments/{appointment}/complete', [TerapisController::class, 'completeAppointment'])->name('appointments.complete');

// Admin Routes
Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
Route::get('/admin/pembayaran', [AdminController::class, 'pembayaran'])->name('admin.pembayaran');
Route::patch('/admin/pembayaran/{appointment}/approve', [AdminController::class, 'approvePembayaran'])->name('admin.pembayaran.approve');
Route::patch('/admin/pembayaran/{appointment}/reject', [AdminController::class, 'rejectPembayaran'])->name('admin.pembayaran.reject');
Route::post('/admin/pembayaran/{appointment}/sync-midtrans', [AdminController::class, 'syncMidtransPembayaran'])->name('admin.pembayaran.sync');
Route::get('/admin/cuti', [AdminController::class, 'cuti'])->name('admin.cuti');
Route::patch('/admin/cuti/{leaveRequest}/approve', [AdminController::class, 'approveCuti'])->name('admin.cuti.approve');
Route::patch('/admin/cuti/{leaveRequest}/reject', [AdminController::class, 'rejectCuti'])->name('admin.cuti.reject');
Route::get('/admin/katalog', [AdminController::class, 'katalog'])->name('admin.katalog');
Route::post('/admin/katalog', [AdminController::class, 'storeKatalog'])->name('admin.katalog.store');
Route::get('/admin/laporan', [AdminController::class, 'dashboard'])->name('admin.laporan');
