<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Products managed from the app: drafts, several pictures, stock per option value, and a key per "add" so a request
 * repeated after a lost connection never adds a product or a picture twice. Every product keeps its present picture
 * as the main one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('draft')->default(false)->after('listed_on_menu');
            $table->foreignId('created_by')->nullable()->after('draft')->constrained('users')->nullOnDelete();
            $table->uuid('client_key')->nullable()->unique()->after('created_by');
        });

        Schema::table('option_values', function (Blueprint $table) {
            $table->unsignedInteger('stock_qty')->nullable()->after('price');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->boolean('is_main')->default(false);
            $table->foreignId('option_value_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->uuid('client_key')->nullable()->unique();
            $table->timestamps();
            $table->index(['product_id', 'sort']);
        });

        DB::table('product_images')->insertUsing(
            ['product_id', 'path', 'is_main', 'created_at', 'updated_at'],
            DB::table('products')->whereNotNull('image')->where('image', '!=', '')
                ->selectRaw('id, image, 1, now(), now()'),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::table('option_values', fn (Blueprint $table) => $table->dropColumn('stock_qty'));
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['draft', 'client_key']);
        });
    }
};
