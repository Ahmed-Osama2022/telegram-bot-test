<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Telegram\Bot\Api;
use Telegram\Bot\Exceptions\TelegramSDKException;

/**
 * Registers the application's public URL as the Telegram bot webhook.
 *
 * The secret token is sent to Telegram so it can be returned in the
 * X-Telegram-Bot-Api-Secret-Token header of every webhook request.
 */
final class SetTelegramWebhook extends Command
{
  protected $signature = 'telegram:set-webhook
                          {--url= : Override the webhook URL from config}
                          {--drop-pending : Drop updates queued on Telegram before the webhook is set}';

  protected $description = 'Register the Telegram bot webhook with the configured URL and secret';

  /**
   * Register the webhook with Telegram.
   */
  public function handle(): int
  {
    $bot = (string) config('telegram.default');
    $url = (string) ($this->option('url') ?: config("telegram.bots.{$bot}.webhook_url"));

    if ($url === '' || ! str_starts_with($url, 'https://')) {
      $this->error('A public HTTPS webhook URL is required. Set TELEGRAM_WEBHOOK_URL or pass --url.');

      return self::FAILURE;
    }

    $params = [
      'url' => $url,
      'drop_pending_updates' => (bool) $this->option('drop-pending'),
    ];

    $secret = (string) config('telegram.webhook_secret');

    if ($secret !== '') {
      $params['secret_token'] = $secret;
    }

    $allowedUpdates = config("telegram.bots.{$bot}.allowed_updates");

    if (is_array($allowedUpdates) && $allowedUpdates !== []) {
      $params['allowed_updates'] = $allowedUpdates;
    }

    try {
      $telegram = app(Api::class);

      if (! $telegram->setWebhook($params)) {
        $this->error('Telegram rejected the webhook registration.');

        return self::FAILURE;
      }
    } catch (TelegramSDKException $exception) {
      $this->error('Unable to register the webhook: '.$exception->getMessage());

      return self::FAILURE;
    }

    $this->info("Webhook registered at {$url}.");

    if ($secret === '') {
      $this->warn('TELEGRAM_WEBHOOK_SECRET is not set; requests are not verified.');
    }

    return self::SUCCESS;
  }
}
