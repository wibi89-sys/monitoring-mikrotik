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
        Schema::create('router_hosts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('ip_address', 45);
            $table->string('category', 40)->default('server');
            $table->enum('status', ['up', 'down', 'unknown'])->default('unknown');
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedTinyInteger('consecutive_failures')->default(0);
            $table->timestamp('last_alerted_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['router_id', 'ip_address']);
            $table->index(['router_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_hosts');
    }
};
