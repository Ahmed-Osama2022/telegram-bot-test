<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;

/**
 * Responds to the /start command.
 *
 * Register additional commands in config/telegram.php under the bot's
 * "commands" array to make them available to the command bus.
 */
final class StartCommand extends Command
{
  protected string $name = 'start';

  protected string $description = 'Start interacting with the bot';

  public function handle(): void
  {
    $this->replyWithMessage([
      'text' => 'Hello! I am your Telegram bot. Send /help to see what I can do.',
    ]);
  }
}
