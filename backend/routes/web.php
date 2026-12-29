<?php

use App\Http\Controllers\CsvApiController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');
Route::redirect('/app', '/csv-app/')->name('csv.app');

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
