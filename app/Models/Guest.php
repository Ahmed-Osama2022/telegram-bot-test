<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
    'username',
    'first_name',
    'last_name',
    'language_code',
    'is_bot',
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
      'is_bot' => 'boolean',
    ];
  }

  /**
   * Every update/message received from this guest, oldest first.
   */
  public function messages(): HasMany
  {
    return $this->hasMany(GuestMessage::class);
  }
}
