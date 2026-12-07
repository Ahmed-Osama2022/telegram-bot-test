<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TelegramGuestRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api;
use Throwable;

/**
 * Receives updates from Telegram and dispatches them to the command bus.
 *
 * Telegram retries non-2xx responses, so failures are logged and acknowledged
 * to avoid repeated deliveries. Move slow work into queued jobs as the bot
 * grows to keep the response fast.
 */
final class TelegramWebhookController extends Controller
{
  public function __construct(
    private readonly TelegramGuestRecorder $guests,
  ) {
  }

  /**
   * Handle an incoming Telegram webhook update.
   */
  public function __invoke(Request $request): Response
  {
    $secret = (string) config('telegram.webhook_secret');

    // When a secret is configured, Telegram must echo it back in this header.
    if ($secret !== '' && ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
      abort(403, 'Invalid Telegram webhook secret.');
    }

    // Store every update before handling it so failed commands are still recorded.
    try {
      $this->guests->record($request->all());
    } catch (Throwable $exception) {
      Log::error('Unable to record the incoming Telegram guest.', [
        'exception' => $exception,
      ]);
    }

    try {
      // Reads the raw request body and runs the matching registered command.
      app(Api::class)->commandsHandler(true);
    } catch (Throwable $exception) {
      Log::error('Telegram webhook processing failed.', [
        'exception' => $exception,
      ]);
    }

    return response()->noContent();
  }
}
