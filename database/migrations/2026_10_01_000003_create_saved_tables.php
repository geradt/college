<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_colleges', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('college_id');
            $table->timestamps();
            $table->primary(['user_id', 'college_id']);
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
        });

        Schema::create('saved_degrees', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('degree_id');
            $table->timestamps();
            $table->primary(['user_id', 'degree_id']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_degrees');
        Schema::dropIfExists('saved_colleges');
    }
};
