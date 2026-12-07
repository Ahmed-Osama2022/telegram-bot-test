<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A Telegram user (or chat) that has interacted with the bot.
 *
 * The raw update payload is kept in addition to the mapped columns so any
 * extra information sent by Telegram remains available.
 */
class Guest extends Model
{
  /**
   * The attributes that are mass assignable.
   *
   * @var list<string>
   */
  protected $fillable = [
    'telegram_id',
    'chat_id',
    'username',
    'first_name',
    'last_name',
    'language_code',
    'is_bot',
    'chat_type',
    'update_type',
    'last_message',
    'payload',
    'updates_count',
    'first_seen_at',
    'last_seen_at',
  ];

  /**
   * Get the attributes that should be cast.
   *
   * @return array<string, string>
   */
  protected function casts(): array
  {
    return [
      'telegram_id' => 'integer',
      'chat_id' => 'integer',
      'is_bot' => 'boolean',
      'payload' => 'array',
      'updates_count' => 'integer',
      'first_seen_at' => 'datetime',
      'last_seen_at' => 'datetime',
    ];
  }
}
