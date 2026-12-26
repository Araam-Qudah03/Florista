<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The shop status (open, busy, paused) replaces the "receiving orders" switch. The current value moves over: on becomes
 * open, off becomes paused. Every change is kept in shop_status_changes with who made it and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_status_changes', function (Blueprint $table) {
            $table->id();
            $table->string('status', 10);
            $table->unsignedSmallInteger('extra_minutes')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20);
            $table->timestamp('created_at')->useCurrent();
        });

        $legacy = DB::table('shop_settings')->where('key', 'receiving_orders')->value('value');

        if ($legacy !== null) {
            $status = json_decode($legacy, true) === false ? 'paused' : 'open';
            $now = now();

            DB::table('shop_settings')->updateOrInsert(
                ['key' => 'shop_status'],
                ['value' => json_encode(['status' => $status, 'changed_at' => $now->toIso8601String(), 'changed_by' => null], JSON_UNESCAPED_UNICODE), 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('shop_settings')->where('key', 'receiving_orders')->delete();
            DB::table('shop_status_changes')->insert(['status' => $status, 'source' => 'migration', 'created_at' => $now]);
        }
    }

    public function down(): void
    {
        $saved = DB::table('shop_settings')->where('key', 'shop_status')->value('value');
        $paused = $saved !== null && (json_decode($saved, true)['status'] ?? 'open') === 'paused';

        DB::table('shop_settings')->updateOrInsert(
            ['key' => 'receiving_orders'],
            ['value' => json_encode(! $paused), 'created_at' => now(), 'updated_at' => now()],
        );
        DB::table('shop_settings')->where('key', 'shop_status')->delete();

        Schema::dropIfExists('shop_status_changes');
    }
};
