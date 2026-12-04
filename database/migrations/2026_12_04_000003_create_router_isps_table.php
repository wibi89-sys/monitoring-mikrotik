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
        Schema::create('router_isps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('isp_label');
            $table->string('interface_name');
            $table->string('gateway_ip', 45)->nullable();
            $table->string('ping_target');
            $table->unsignedInteger('latency_ms')->nullable();
            $table->enum('status', ['up', 'down']);
            $table->timestamps();

            $table->index(['router_id', 'interface_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_isps');
    }
};
