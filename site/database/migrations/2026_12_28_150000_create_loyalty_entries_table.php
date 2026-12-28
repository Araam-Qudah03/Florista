<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Loyalty points as a ledger: a customer's balance is the sum of the entries, so every point can be explained.
     */
    public function up(): void
    {
        Schema::create('loyalty_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('points');
            $table->string('reason', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            // An order earns, spends and gives back points once, also when two devices press the same button
            $table->unique(['order_id', 'type']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedInteger('points_used')->default(0)->after('discount');
            $table->unsignedInteger('points_earned')->default(0)->after('points_used');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['points_used', 'points_earned']));
        Schema::dropIfExists('loyalty_entries');
    }
};
