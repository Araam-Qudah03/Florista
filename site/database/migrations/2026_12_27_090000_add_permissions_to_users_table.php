<?php

use App\Enums\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One switch per permission for staff accounts, and a disabled state. Accounts that already exist keep what they
 * could do until now (the orders and the day's sales); new accounts start with nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('role');
            $table->timestamp('disabled_at')->nullable()->after('permissions');
        });

        DB::table('users')->where('role', 'staff')->update([
            'permissions' => json_encode(array_column(Permission::existingStaff(), 'value')),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['permissions', 'disabled_at']);
        });
    }
};
