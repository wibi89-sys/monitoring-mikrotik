<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->after('password');
            $table->json('permissions')->nullable()->after('role');
            $table->string('whatsapp_number', 30)->nullable()->after('permissions');
            $table->boolean('notify_whatsapp')->default(true)->after('whatsapp_number');
        });

        DB::table('users')
            ->where('email', 'admin@mikrotik.local')
            ->update(['role' => 'admin']);

        if (DB::table('users')->where('role', 'admin')->count() === 0) {
            $firstUserId = DB::table('users')->orderBy('id')->value('id');
            if ($firstUserId !== null) {
                DB::table('users')->where('id', $firstUserId)->update(['role' => 'admin']);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'permissions', 'whatsapp_number', 'notify_whatsapp']);
        });
    }
};
