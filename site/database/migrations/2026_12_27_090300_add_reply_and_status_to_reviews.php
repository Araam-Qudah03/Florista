<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shop hides a review or replies to it. "product_id" is for reviews about one product; the site's form asks about
 * the shop as a whole, so it is empty today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->timestamp('hidden_at')->nullable()->after('approved');
            $table->string('reply', 500)->nullable()->after('hidden_at');
            $table->timestamp('replied_at')->nullable()->after('reply');
            $table->foreignId('replied_by')->nullable()->after('replied_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('replied_by');
            $table->dropColumn(['hidden_at', 'reply', 'replied_at']);
        });
    }
};
