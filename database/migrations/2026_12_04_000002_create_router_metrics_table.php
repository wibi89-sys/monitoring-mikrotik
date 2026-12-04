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
        Schema::create('router_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->unsignedTinyInteger('cpu_load');
            $table->unsignedBigInteger('free_memory');
            $table->unsignedBigInteger('total_memory');
            $table->string('uptime');
            $table->unsignedBigInteger('rx_bps');
            $table->unsignedBigInteger('tx_bps');
            $table->timestamp('recorded_at')->index();

            $table->index(['router_id', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_metrics');
    }
};
