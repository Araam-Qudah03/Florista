<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The delivery time told to the customer: a range in minutes when the order is placed, then a time of day once
     * the shop accepts it. Older orders have none.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->boolean('express')->default(false)->after('distance_km');
            $table->unsignedSmallInteger('delivery_from_minutes')->nullable()->after('express');
            $table->unsignedSmallInteger('delivery_to_minutes')->nullable()->after('delivery_from_minutes');
            $table->timestamp('delivery_due_from')->nullable()->after('delivery_to_minutes');
            $table->timestamp('delivery_due_to')->nullable()->after('delivery_due_from');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['express', 'delivery_from_minutes', 'delivery_to_minutes', 'delivery_due_from', 'delivery_due_to']);
        });
    }
};
