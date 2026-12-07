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
    // SQLite refuses to drop a column that is still indexed, so remove it first.
    Schema::table('guests', function (Blueprint $table) {
      $table->dropIndex(['chat_id']);
    });

    // History now lives only in guest_messages; guests keeps identity data.
    Schema::table('guests', function (Blueprint $table) {
      $table->dropColumn([
        'chat_id',
        'chat_type',
        'update_type',
        'last_message',
        'payload',
        'updates_count',
        'first_seen_at',
        'last_seen_at',
      ]);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::table('guests', function (Blueprint $table) {
      $table->bigInteger('chat_id')->nullable()->index();
      $table->string('chat_type', 32)->nullable();
      $table->string('update_type', 50)->nullable();
      $table->text('last_message')->nullable();
      $table->json('payload')->nullable();
      $table->unsignedInteger('updates_count')->default(0);
      $table->timestamp('first_seen_at')->nullable();
      $table->timestamp('last_seen_at')->nullable();
    });
  }
};
