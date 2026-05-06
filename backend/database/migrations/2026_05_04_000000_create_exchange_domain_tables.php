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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3)->unique();
            $table->string('name')->nullable();
            $table->string('symbol', 8)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('legal_address')->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bank_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable();
            $table->string('name');
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['bank_id', 'external_id']);
            $table->index(['latitude', 'longitude']);
        });

        Schema::create('exchange_rate_sources', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('base_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exchange_rate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('exchange_rate_sources')->cascadeOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('base_currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->string('rate_type', 32)->default('bank_cash');
            $table->decimal('buy_rate', 16, 6)->nullable();
            $table->decimal('sell_rate', 16, 6)->nullable();
            $table->decimal('official_rate', 16, 6)->nullable();
            $table->decimal('mid_rate', 16, 6)->nullable();
            $table->timestamp('effective_at');
            $table->timestamp('fetched_at');
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['source_id', 'currency_id', 'effective_at']);
            $table->index(['bank_id', 'currency_id', 'effective_at']);
            $table->index(['rate_type', 'effective_at']);
        });

        Schema::create('significant_rate_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('snapshot_id')->constrained('exchange_rate_snapshots')->cascadeOnDelete();
            $table->foreignId('source_id')->constrained('exchange_rate_sources')->cascadeOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('base_currency_id')->nullable()->constrained('currencies')->nullOnDelete();
            $table->string('rate_kind', 16);
            $table->string('direction', 8);
            $table->decimal('previous_rate', 16, 6);
            $table->decimal('current_rate', 16, 6);
            $table->decimal('change_percent', 8, 4);
            $table->decimal('threshold_percent', 5, 2)->default(5);
            $table->timestamp('period_started_at')->nullable();
            $table->timestamp('period_ended_at')->nullable();
            $table->timestamp('detected_at');
            $table->timestamps();

            $table->index(['currency_id', 'detected_at']);
            $table->index(['bank_id', 'currency_id', 'detected_at']);
            $table->index(['source_id', 'rate_kind', 'detected_at']);
        });

        Schema::create('user_notification_settings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('email_notifications_enabled')->default(true);
            $table->boolean('significant_changes_enabled')->default(true);
            $table->decimal('threshold_percent', 5, 2)->default(5);
            $table->timestamps();
        });

        Schema::create('user_rate_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 32)->default('currency_rate_change');
            $table->json('banks')->nullable();
            $table->json('currencies')->nullable();
            $table->string('rate_kind', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('email_notifications_enabled')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
            $table->index(['user_id', 'event_type']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('significant_rate_change_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 32)->default('email');
            $table->string('status', 32)->default('pending');
            $table->string('recipient_email');
            $table->string('subject')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['significant_rate_change_id', 'status']);
        });

        Schema::create('data_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->nullable()->constrained('exchange_rate_sources')->nullOnDelete();
            $table->string('sync_type', 32);
            $table->string('status', 32)->default('running');
            $table->unsignedInteger('records_processed')->default(0);
            $table->unsignedInteger('records_created')->default(0);
            $table->unsignedInteger('records_updated')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['sync_type', 'status']);
            $table->index(['source_id', 'started_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_sync_runs');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('user_rate_subscriptions');
        Schema::dropIfExists('user_notification_settings');
        Schema::dropIfExists('significant_rate_changes');
        Schema::dropIfExists('exchange_rate_snapshots');
        Schema::dropIfExists('exchange_rate_sources');
        Schema::dropIfExists('bank_branches');
        Schema::dropIfExists('banks');
        Schema::dropIfExists('currencies');
    }
};
