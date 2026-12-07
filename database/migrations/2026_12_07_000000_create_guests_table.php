<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    Schema::create('guests', function (Blueprint $table) {
      $table->id();

      // Telegram user id, or the chat id when the update has no sender (e.g. channel posts).
      $table->bigInteger('telegram_id')->unique();

      // Signed because group/channel chat ids are negative.
      $table->bigInteger('chat_id')->nullable()->index();

      $table->string('username')->nullable();
      $table->string('first_name')->nullable();
      $table->string('last_name')->nullable();
      $table->string('language_code', 16)->nullable();
      $table->boolean('is_bot')->default(false);
      $table->string('chat_type', 32)->nullable();

      // Type of the last update received and a short description of it.
      $table->string('update_type', 50)->nullable();
      $table->text('last_message')->nullable();

      // Full raw update so nothing Telegram sends is lost.
      $table->json('payload')->nullable();

      $table->unsignedInteger('updates_count')->default(0);
      $table->timestamp('first_seen_at')->nullable();
      $table->timestamp('last_seen_at')->nullable();
      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('guests');
  }
};
