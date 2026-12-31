<?php

use App\Http\Controllers\Api\FormasiApiController;
use App\Http\Controllers\Api\PembayaranWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/formasi/meta', [FormasiApiController::class, 'meta'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.meta');
    Route::get('/formasi/sebaran', [FormasiApiController::class, 'sebaran'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.sebaran');
    Route::get('/formasi/provinsi-detail', [FormasiApiController::class, 'detailProvinsi'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.provinsi-detail');
    Route::get('/formasi/bandingkan', [FormasiApiController::class, 'bandingkan'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.bandingkan');
    Route::get('/formasi/simulasi', [FormasiApiController::class, 'simulasi'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.simulasi');
    Route::get('/formasi', [FormasiApiController::class, 'index'])
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.index');
    Route::get('/formasi/{formasi}', [FormasiApiController::class, 'show'])
        ->whereNumber('formasi')
        ->middleware('throttle:60,1')
        ->name('api.v1.formasi.show');
    Route::post('/webhook/pembayaran', [PembayaranWebhookController::class, 'handle'])
        ->middleware('throttle:60,1')
        ->name('api.v1.webhook.pembayaran');
});
