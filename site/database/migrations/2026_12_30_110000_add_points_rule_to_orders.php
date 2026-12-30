<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How the points of an order were counted (the owner may change the rules later), and what the customer had left.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->json('points_rule')->nullable()->after('points_used');
            $table->unsignedInteger('points_left')->nullable()->after('points_rule');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['points_rule', 'points_left']));
    }
};
