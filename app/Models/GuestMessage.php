<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single incoming Telegram update/message from a guest.
 *
 * Every webhook update is stored as its own row so the full conversation
 * history is preserved instead of only the latest message.
 */
class GuestMessage extends Model
{
  /**
   * The attributes that are mass assignable.
   *
   * @var list<string>
   */
  protected $fillable = [
    'guest_id',
    'telegram_update_id',
    'update_type',
    'telegram_message_id',
    'chat_id',
    'message_type',
    'text',
    'payload',
    'sent_at',
  ];

  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'telegram_update_id' => 'integer',
      'telegram_message_id' => 'integer',
      'chat_id' => 'integer',
      'payload' => 'array',
      'sent_at' => 'datetime',
    ];
  }

  /**
   * The guest that sent the message.
   */
  public function guest(): BelongsTo
  {
    return $this->belongsTo(Guest::class);
  }
}
