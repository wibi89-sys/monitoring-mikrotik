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
        Schema::table('alert_logs', function (Blueprint $table) {
            $table->string('alert_type', 40)->change();
        });

        Schema::table('router_isps', function (Blueprint $table) {
            $table->unsignedTinyInteger('consecutive_failures')->default(0)->after('status');
            $table->timestamp('last_alerted_at')->nullable()->after('consecutive_failures');
        });

        Schema::table('routers', function (Blueprint $table) {
            $table->timestamp('last_alerted_at')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn('last_alerted_at');
        });

        Schema::table('router_isps', function (Blueprint $table) {
            $table->dropColumn(['consecutive_failures', 'last_alerted_at']);
        });
    }
};
