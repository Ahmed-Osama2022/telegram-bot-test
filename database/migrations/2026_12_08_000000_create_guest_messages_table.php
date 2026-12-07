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
    Schema::create('guest_messages', function (Blueprint $table) {
      $table->id();

      $table->foreignId('guest_id')->constrained()->cascadeOnDelete();

      // Telegram's update_id is unique per bot, so retried deliveries are not duplicated.
      $table->bigInteger('telegram_update_id')->nullable()->unique();

      $table->string('update_type', 50);
      $table->bigInteger('telegram_message_id')->nullable();
      $table->bigInteger('chat_id')->nullable();
      $table->string('message_type', 50)->nullable();
      $table->text('text')->nullable();

      // Full raw update so every request detail is retained.
      $table->json('payload');

      // Telegram's original date for the message.
      $table->timestamp('sent_at')->nullable();
      $table->timestamps();

      $table->index(['guest_id', 'created_at']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('guest_messages');
  }
};
