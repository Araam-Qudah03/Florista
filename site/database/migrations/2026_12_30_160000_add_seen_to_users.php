<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The newest booking, review and message each account has opened in the app: {"bookings": 12, …}.
     */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('seen')->nullable()->after('permissions'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('seen'));
    }
};
