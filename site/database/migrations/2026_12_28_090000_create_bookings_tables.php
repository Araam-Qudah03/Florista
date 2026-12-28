<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Advance bookings (docs/BRIEF.md 8.9) and the days or times the shop closed for them.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Kept with the booking: the product may be renamed later
            $table->string('product_ar', 200);
            $table->string('product_en', 200)->default('');
            $table->date('date');
            $table->string('time', 5);
            // The date as the customer typed it, and the first time they asked for when the shop moved it
            $table->string('date_text', 20);
            $table->date('requested_date')->nullable();
            $table->string('requested_time', 5)->nullable();
            $table->string('name', 80);
            $table->string('phone', 20);
            $table->string('notes', 400)->nullable();
            $table->string('status', 20)->default('pending');
            $table->json('history');
            $table->string('locale', 2)->default('ar');
            $table->timestamps();
            $table->index(['date', 'time']);
            $table->index('status');
        });

        Schema::create('booking_blocks', function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            // null: the whole day
            $table->string('time', 5)->nullable();
            $table->string('reason', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_blocks');
        Schema::dropIfExists('bookings');
    }
};
