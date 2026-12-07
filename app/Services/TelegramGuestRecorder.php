<?php

namespace App\Services;

use App\Models\Guest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Persists every incoming Telegram update as a guest record plus a message.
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
   * Message keys used to label the kind of content that was sent.
   *
   * @var list<string>
   */
  private const MESSAGE_TYPES = [
    'text',
    'photo',
    'video',
    'audio',
    'voice',
    'document',
    'sticker',
    'animation',
    'video_note',
    'contact',
    'location',
    'venue',
    'poll',
    'dice',
    'game',
    'invoice',
    'successful_payment',
    'new_chat_members',
    'left_chat_member',
    'pinned_message',
  ];

  /**
   * Store the incoming update on the matching guest and append its message.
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

    // Keep the guest identity row and append the request to its message history.
    return DB::transaction(function () use ($update, $updateType, $data, $sender, $chat, $telegramId): Guest {
      $guest = Guest::query()->updateOrCreate(
        ['telegram_id' => (int) $telegramId],
        [
          'username' => $sender['username'] ?? null,
          'first_name' => $sender['first_name'] ?? null,
          'last_name' => $sender['last_name'] ?? null,
          'language_code' => $sender['language_code'] ?? null,
          'is_bot' => (bool) ($sender['is_bot'] ?? false),
        ],
      );

      $this->storeMessage($guest, $update, $updateType, $data, $chat);

      return $guest;
    });
  }

  /**
   * Append the update to the guest's message history.
   *
   * Updates are keyed by Telegram's update_id so retried webhook deliveries
   * update the existing row instead of creating duplicates.
   *
   * @param  array<string, mixed>  $update
   * @param  array<string, mixed>  $data
   * @param  array<string, mixed>|null  $chat
   */
  private function storeMessage(Guest $guest, array $update, string $updateType, array $data, ?array $chat): void
  {
    $attributes = [
      'update_type' => $updateType,
      'telegram_message_id' => $data['message_id'] ?? ($data['message']['message_id'] ?? null),
      'chat_id' => $chat['id'] ?? null,
      'message_type' => $this->messageType($data),
      'text' => $this->lastMessage($updateType, $data),
      'payload' => $update,
      'sent_at' => $this->sentAt($data),
    ];

    if (isset($update['update_id'])) {
      $guest->messages()->updateOrCreate(
        ['telegram_update_id' => (int) $update['update_id']],
        $attributes,
      );

      return;
    }

    // Updates without an update_id cannot de-duplicate, so always insert them.
    $guest->messages()->create($attributes);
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
   * Label the content type of a message (text, photo, document, ...).
   *
   * @param  array<string, mixed>  $data
   */
  private function messageType(array $data): ?string
  {
    foreach (self::MESSAGE_TYPES as $type) {
      if (array_key_exists($type, $data)) {
        return $type;
      }
    }

    return null;
  }

  /**
   * Resolve the date Telegram attached to the message.
   *
   * @param  array<string, mixed>  $data
   */
  private function sentAt(array $data): ?CarbonImmutable
  {
    $timestamp = $data['date'] ?? ($data['message']['date'] ?? null);

    if (! is_numeric($timestamp)) {
      return null;
    }

    return CarbonImmutable::createFromTimestamp((int) $timestamp);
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
