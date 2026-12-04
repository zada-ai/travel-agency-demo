<?php

use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Webhooks\PkfareWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API & webhook routes (no CSRF — signature/verification guarded instead)
|--------------------------------------------------------------------------
*/

Route::get('/status', fn () => response()->json(['ok' => true, 'version' => '1.0.0']));

// PKFare async notifications (ported from flygasal-api). Each is signature-checked
// inside the controller before any state change.
Route::prefix('pkfare')->group(function () {
    Route::post('/ticket-issuance-notify-v2', [PkfareWebhookController::class, 'ticketIssuanceNotify']);
    Route::post('/refund-result',             [PkfareWebhookController::class, 'refundResultNotify']);
    Route::post('/reimbursed-result',         [PkfareWebhookController::class, 'reimbursedResultNotify']);
    Route::post('/schedule-change',           [PkfareWebhookController::class, 'scheduleChangeNotify']);
});

// Payment gateway return/callback (pak-pay verifies the signature in PaymentService).
Route::match(['get', 'post'], '/payments/callback/{gateway}', [PaymentCallbackController::class, 'handle'])
    ->name('payments.callback');
