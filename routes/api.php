<?php

use App\Http\Controllers\AcademicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SnbpController;
use App\Http\Controllers\AiConsultationController;

Route::middleware('auth:sanctum')->group(function () {
    // ... rute lainnya ...

    // Rute AI Consultation
    Route::get('/ai/consult', [AiConsultationController::class, 'consult']);
});

Route::middleware('auth:sanctum')->group(function () {
    // ... rute academic yang tadi ...

    // Rute Fitur SNBP
    Route::post('/snbp/submit', [SnbpController::class, 'store']); // Siswa input kampus
    Route::get('/snbp/list', [SnbpController::class, 'index']);    // Guru BK cek semua siswa
});

// Cek status login user
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Rute Terproteksi (Harus Login)
Route::middleware('auth:sanctum')->group(function () {
    
    // Fitur Nilai (Gunakan Logic dari AcademicController)
    Route::post('/input-nilai', [AcademicController::class, 'store']); // Guru input nilai
    Route::get('/my-grades', [AcademicController::class, 'myGrades']); // Siswa lihat nilai
    
});
