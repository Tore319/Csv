<?php

use App\Http\Controllers\CsvApiController;
use App\Http\Controllers\CsvController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('inicio');
})->name('inicio');

Route::post('/csv/show', [CsvController::class, 'show'])->name('show');
Route::get('/csv/document/{code}', [CsvApiController::class, 'preview'])
    ->where('code', '[A-Za-z0-9-]{1,64}')->middleware('throttle:25,1')->name('csv.document');

Route::redirect('/app', '/csv-app/');

Route::prefix('api/csv')->controller(CsvApiController::class)->group(function () {
    Route::get('/session', 'session');
    Route::post('/session', 'login');
    Route::delete('/session', 'logout')->middleware('auth');
    Route::post('/verify', 'verify')->middleware('throttle:25,1');
    Route::post('/download', 'download')->middleware('throttle:25,1');

    Route::middleware(['auth', 'can:manage-csv'])->group(function () {
        Route::get('/documents', 'index');
        Route::post('/documents', 'store');
        Route::delete('/documents/{id}', 'destroy')->whereNumber('id');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/csv/search', [CsvController::class, 'search'])->name('search');
    Route::resource('/csv',CsvController::class);
    // Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
