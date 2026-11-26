<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per reminder already emailed, so the daily run never sends the
 * same one twice. `about` names what it was for, e.g. deadline:12:14 is the
 * 14-day reminder for deadline 12, and event:3 is the notice for event 3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sent_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('about', 60);
            $table->timestamp('sent_at');
            $table->unique(['user_id', 'about']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_notifications');
    }
};
