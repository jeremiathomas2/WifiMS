<?php

use App\Http\Controllers\Api\AgentVoucherController;
use App\Http\Middleware\AuthenticateAgentToken;
use Illuminate\Support\Facades\Route;

Route::middleware(AuthenticateAgentToken::class)->prefix('agent')->group(function () {
    Route::post('/voucher', [AgentVoucherController::class, 'issue'])->name('agent.voucher.issue');
});