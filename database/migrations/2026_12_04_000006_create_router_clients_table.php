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
        Schema::create('router_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('ip_address', 45);
            $table->string('mac_address', 32);
            $table->string('hostname')->nullable();
            $table->string('comment')->nullable();
            $table->string('dhcp_server', 100)->nullable();
            $table->string('lease_status', 32)->default('bound');
            $table->string('expires_after', 64)->nullable();
            $table->unsignedInteger('active_connections')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->boolean('blocked_applied')->default(false);
            $table->timestamp('last_seen')->nullable();
            $table->timestamps();

            $table->unique(['router_id', 'mac_address']);
            $table->index(['router_id', 'lease_status']);
            $table->index(['router_id', 'is_blocked']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_clients');
    }
};
