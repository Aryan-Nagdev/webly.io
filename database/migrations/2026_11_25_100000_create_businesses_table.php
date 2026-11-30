<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('city')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('twitter_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('google_business_url')->nullable();
            $table->json('extra_links')->nullable();
            $table->text('notes')->nullable();
            $table->json('collected_information')->nullable();
            $table->json('collection_errors')->nullable();
            $table->json('questions')->nullable();
            $table->json('answers')->nullable();
            $table->json('theme')->nullable();
            $table->string('status')->default('draft');
            $table->string('public_slug')->nullable()->unique();
            $table->string('published_url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('last_collected_at')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->text('generation_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
