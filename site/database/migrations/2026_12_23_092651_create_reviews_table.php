<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customer reviews for the home page («شو بيحكوا زبائننا؟»). Customers send them from the home page and they
     * stay hidden until the shop approves them; the shop can also add reviews it received on WhatsApp or Instagram.
     * Only real reviews: none are seeded (BRIEF 8.13).
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('text');
            $table->string('source', 20)->default('customer');
            $table->boolean('approved')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('locale', 2)->default('ar');
            $table->timestamps();

            $table->index(['approved', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
