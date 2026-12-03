<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Read-only subscriptions to external calendar feeds (ICS URLs). Each fills its own calendar;
     * synced events remember which subscription owns them and their provider UID.
     */
    public function up(): void
    {
        Schema::create('calendar_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('calendar_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 32)->default('ics_url');
            $table->text('url');
            $table->string('etag')->nullable();
            $table->string('last_modified')->nullable();
            $table->char('content_hash', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_error')->nullable();
            $table->unsignedSmallInteger('error_count')->default(0);
            $table->timestamp('paused_at')->nullable();
            $table->timestamps();
        });

        Schema::table('calendar_events', function (Blueprint $table) {
            $table->foreignId('subscription_id')->nullable()->after('calendar_id')->constrained('calendar_subscriptions')->cascadeOnDelete();
            $table->index(['subscription_id', 'ical_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_id');
        });

        Schema::dropIfExists('calendar_subscriptions');
    }
};
