<?php

use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Stateless JSON endpoints. This file is loaded automatically by
| bootstrap/app.php and is prefixed with /api.
|
*/

Route::post('telegram/webhook', TelegramWebhookController::class)
  ->name('telegram.webhook');
