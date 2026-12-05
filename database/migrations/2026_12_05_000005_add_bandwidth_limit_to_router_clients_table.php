<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('router_clients', function (Blueprint $table) {
            $table->string('bandwidth_limit', 32)->nullable()->after('blocked_applied');
            $table->boolean('limit_applied')->default(false)->after('bandwidth_limit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('router_clients', function (Blueprint $table) {
            $table->dropColumn(['bandwidth_limit', 'limit_applied']);
        });
    }
};
