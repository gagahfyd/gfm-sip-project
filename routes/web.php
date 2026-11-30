<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    return redirect()->route($user->homeRouteName());
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/administrasi', function (Request $request) {
        return view('role-area', [
            'user' => $request->user(),
            'areaTitle' => 'Area Staf Administrasi',
            'areaDescription' => 'Halaman verifikasi akses khusus role Staf Administrasi.',
        ]);
    })->middleware('role:'.UserRole::StafAdministrasi->value)->name('administrasi.index');

    Route::get('/direktur', function (Request $request) {
        return view('role-area', [
            'user' => $request->user(),
            'areaTitle' => 'Area Direktur',
            'areaDescription' => 'Halaman verifikasi akses khusus role Direktur.',
        ]);
    })->middleware('role:'.UserRole::Direktur->value)->name('direktur.index');

    Route::get('/lapangan', function (Request $request) {
        return view('role-area', [
            'user' => $request->user(),
            'areaTitle' => 'Area Staf Penerima Lapangan',
            'areaDescription' => 'Halaman verifikasi akses khusus role Staf Penerima Lapangan.',
        ]);
    })->middleware('role:'.UserRole::StafPenerimaLapangan->value)->name('lapangan.index');
});
