<?php

namespace App\Telegram\Commands;

use App\Models\User;
use Telegram\Bot\Commands\Command;

/**
 * Replies to /users with every account in the users table.
 *
 * Telegram caps a message at 4096 characters, so the list is split into
 * consecutive messages without cutting a user entry in half.
 */
final class ListUsersCommand extends Command
{
  protected string $name = 'users';

  protected string $description = 'List the users registered in the application';

  /**
   * Maximum number of characters kept in a single Telegram message.
   */
  private const MAX_MESSAGE_LENGTH = 3800;

  /**
   * Build the user list and send it to the chat that invoked the command.
   */
  public function handle(): void
  {
    $users = User::query()->orderBy('id', 'desc')->get();

    if ($users->isEmpty()) {
      $this->replyWithMessage(['text' => 'No users found.']);

      return;
    }

    $lines = $users->map(
      fn(User $user): string => sprintf('#%d %s <%s>', $user->id, $user->name, $user->email),
    );

    $lines->prepend(sprintf('Users (%d):', $users->count()));

    foreach ($this->chunk($lines->all()) as $message) {
      $this->replyWithMessage(['text' => $message]);
    }
  }

  /**
   * Split lines into messages that fit within Telegram's length limit.
   *
   * @param  list<string>  $lines
   * @return list<string>
   */
  private function chunk(array $lines): array
  {
    $messages = [];
    $buffer = '';

    foreach ($lines as $line) {
      $candidate = $buffer === '' ? $line : $buffer . "\n" . $line;

      if (mb_strlen($candidate) > self::MAX_MESSAGE_LENGTH && $buffer !== '') {
        $messages[] = $buffer;
        $buffer = $line;

        continue;
      }

      $buffer = $candidate;
    }

    if ($buffer !== '') {
      $messages[] = $buffer;
    }

    return $messages;
  }
}
