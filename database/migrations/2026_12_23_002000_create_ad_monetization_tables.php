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
        Schema::create('ad_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('enabled')->default(true);
            $table->boolean('test_mode')->default(true);
            $table->boolean('banner_enabled')->default(true);
            $table->boolean('interstitial_enabled')->default(false);
            $table->unsignedTinyInteger('feed_ad_interval')->default(4);
            $table->unsignedTinyInteger('interstitial_interval')->default(8);
            $table->string('android_banner_unit_id')->nullable();
            $table->string('android_interstitial_unit_id')->nullable();
            $table->string('android_native_unit_id')->nullable();
            $table->string('ios_banner_unit_id')->nullable();
            $table->string('ios_interstitial_unit_id')->nullable();
            $table->string('ios_native_unit_id')->nullable();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ad_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('placement', ['feed_native', 'feed_banner', 'interstitial'])->index();
            $table->enum('event_type', ['impression', 'click', 'skipped'])->index();
            $table->enum('platform', ['android', 'ios', 'web'])->default('android');
            $table->string('ad_unit_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['placement', 'event_type', 'created_at'], 'ad_events_placement_type_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_events');
        Schema::dropIfExists('ad_settings');
    }
};
