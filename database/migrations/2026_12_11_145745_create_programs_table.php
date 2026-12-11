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
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('reward_text');
            $table->string('background_color', 7);
            $table->string('logo_path')->nullable();
            $table->string('hero_image_path')->nullable();
            $table->unsignedSmallInteger('stamps_required');
            $table->unsignedInteger('stamp_cooldown_minutes')->default(60);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
