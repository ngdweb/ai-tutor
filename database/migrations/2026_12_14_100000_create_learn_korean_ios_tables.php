<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('learn_korean_ios_categories')) {
            Schema::create('learn_korean_ios_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('image_path')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('order_index')->default(0);
                $table->timestamps();
                $table->index(['is_active', 'order_index'], 'lki_cat_active_order_idx');
            });
        }

        if (!Schema::hasTable('learn_korean_ios_words')) {
            Schema::create('learn_korean_ios_words', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->string('title')->nullable();
                $table->unsignedInteger('episode_no')->nullable();
                $table->string('video_path');
                $table->string('video_name')->nullable();
                $table->string('thumbnail_path')->nullable();
                $table->longText('json_data');
                $table->boolean('is_visible')->default(true);
                $table->integer('order_index')->default(0);
                $table->timestamps();
                $table->index(['category_id', 'is_visible', 'order_index'], 'lki_cat_vis_order_idx');
                $table->index(['is_visible', 'updated_at'], 'lki_vis_updated_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learn_korean_ios_words');
        Schema::dropIfExists('learn_korean_ios_categories');
    }
};
