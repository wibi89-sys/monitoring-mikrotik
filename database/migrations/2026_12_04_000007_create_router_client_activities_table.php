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
        Schema::create('router_client_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_client_id')->constrained('router_clients')->cascadeOnDelete();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('domain')->nullable();
            $table->string('dst_address', 45);
            $table->unsignedInteger('dst_port')->nullable();
            $table->string('protocol', 16)->default('tcp');
            $table->unsignedInteger('hit_count')->default(1);
            $table->timestamp('last_seen_at')->index();

            $table->index(['router_client_id', 'last_seen_at']);
            $table->index(['router_id', 'last_seen_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_client_activities');
    }
};
