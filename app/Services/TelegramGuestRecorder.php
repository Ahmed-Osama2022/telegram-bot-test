<?php

namespace App\Services;

use App\Models\Guest;

/**
 * Persists every incoming Telegram update as a guest record.
 *
 * Telegram places the sender and chat details in different keys depending on
 * the update type (message, callback query, inline query, ...), so the
 * recorder normalises the common fields and stores the raw update as well.
 */
final class TelegramGuestRecorder
{
  /**
   * Telegram update keys that carry the payload for a given update type.
   *
   * @var list<string>
   */
  private const UPDATE_KEYS = [
    'message',
    'edited_message',
    'channel_post',
    'edited_channel_post',
    'callback_query',
    'inline_query',
    'chosen_inline_result',
    'shipping_query',
    'pre_checkout_query',
    'poll',
    'poll_answer',
    'my_chat_member',
    'chat_member',
    'chat_join_request',
    'business_connection',
    'business_message',
    'edited_business_message',
    'deleted_business_messages',
  ];

  /**
   * Store the incoming update on the matching guest record.
   *
   * Returns null when the update has no sender or chat id to key the record on.
   *
   * @param  array<string, mixed>  $update
   */
  public function record(array $update): ?Guest
  {
    $payload = $this->payload($update);

    if ($payload === null) {
      return null;
    }

    [$updateType, $data] = $payload;

    $sender = $this->sender($data);
    $chat = $data['chat'] ?? ($data['message']['chat'] ?? null);
    $chat = is_array($chat) ? $chat : null;

    $telegramId = $sender['id'] ?? $chat['id'] ?? null;

    if ($telegramId === null) {
      return null;
    }

    $guest = Guest::query()->firstOrNew(['telegram_id' => (int) $telegramId]);

    // Only stamp first_seen_at when the guest is seen for the first time.
    if (! $guest->exists) {
      $guest->first_seen_at = now();
      $guest->updates_count = 0;
    }

    $guest->fill([
      'chat_id' => $chat['id'] ?? null,
      'username' => $sender['username'] ?? null,
      'first_name' => $sender['first_name'] ?? null,
      'last_name' => $sender['last_name'] ?? null,
      'language_code' => $sender['language_code'] ?? null,
      'is_bot' => (bool) ($sender['is_bot'] ?? false),
      'chat_type' => $chat['type'] ?? null,
      'update_type' => $updateType,
      'last_message' => $this->lastMessage($updateType, $data),
      'payload' => $update,
      'updates_count' => (int) $guest->updates_count + 1,
      'last_seen_at' => now(),
    ]);

    $guest->save();

    return $guest;
  }

  /**
   * Resolve the update type and its payload.
   *
   * @param  array<string, mixed>  $update
   * @return array{0: string, 1: array<string, mixed>}|null
   */
  private function payload(array $update): ?array
  {
    foreach (self::UPDATE_KEYS as $key) {
      if (isset($update[$key]) && is_array($update[$key])) {
        return [$key, $update[$key]];
      }
    }

    // Unknown update types are still stored so their payload is not lost.
    foreach ($update as $key => $value) {
      if ($key !== 'update_id' && is_array($value)) {
        return [$key, $value];
      }
    }

    return null;
  }

  /**
   * Resolve the Telegram user that triggered the update.
   *
   * @param  array<string, mixed>  $data
   * @return array<string, mixed>
   */
  private function sender(array $data): array
  {
    $sender = $data['from'] ?? $data['user'] ?? null;

    return is_array($sender) ? $sender : [];
  }

  /**
   * Extract a short, human-readable description of the update.
   *
   * @param  array<string, mixed>  $data
   */
  private function lastMessage(string $updateType, array $data): ?string
  {
    return match ($updateType) {
      'callback_query' => $data['data'] ?? null,
      'inline_query', 'chosen_inline_result' => $data['query'] ?? null,
      default => $data['text'] ?? $data['caption'] ?? null,
    };
  }
}
