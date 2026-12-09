<?php

use App\Http\Middleware\AuditTrail;
use App\Http\Middleware\CheckAppVersion;
use App\Http\Middleware\DecryptRequestPayload;
use App\Http\Middleware\EncryptResponsePayload;
use Illuminate\Support\Facades\Route;





// POST only: this credits money. A money-moving webhook must never respond to GET.
Route::post('/webhooks/baas', [\App\Http\Controllers\BaasController::class, 'webhook']);

Route::fallback(function () {
    return response()->json(['message' => 'Not found.'], 404);
})->withoutMiddleware([
    DecryptRequestPayload::class,
    EncryptResponsePayload::class,
    CheckAppVersion::class,
    AuditTrail::class,
]);

