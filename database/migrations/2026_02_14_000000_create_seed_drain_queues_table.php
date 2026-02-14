<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seed_drain_queues')) {
            return;
        }

        Schema::create('seed_drain_queues', function (Blueprint $table) {
            $table->id();
            $table->string('queue_key', 191)->unique();
            $table->longText('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seed_drain_queues');
    }
};
