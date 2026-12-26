<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who changed what and when: accounts, permissions, products, pictures, categories and reviews. Orders and the shop
 * status keep their own histories. The name is copied, so an entry stays readable after its account is gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 80)->nullable();
            $table->string('action', 20);
            $table->string('subject_type', 30);
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_label')->nullable();
            $table->json('changes');
            $table->string('source', 10);
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_logs');
    }
};
