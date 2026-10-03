<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colleges', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('short');
            $table->string('type');
            $table->string('city');
            $table->string('region');
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->unsignedInteger('students');
            $table->string('setting');
            $table->unsignedInteger('tuition');
            $table->string('admit');
            $table->text('vibe');
            $table->text('housing');
        });

        Schema::create('careers', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title');
            $table->unsignedInteger('fl_median');
            $table->unsignedInteger('pay_low');
            $table->unsignedInteger('pay_high');
            $table->string('growth');
            $table->text('description');
            $table->text('day');
        });

        Schema::create('degrees', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('credential');
            $table->string('field');
            $table->string('years');
            $table->text('why');
            $table->json('courses');
            $table->json('story')->nullable();
        });

        Schema::create('college_degree', function (Blueprint $table) {
            $table->string('degree_id');
            $table->string('college_id');
            $table->unsignedSmallInteger('position');
            $table->primary(['degree_id', 'college_id']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
        });

        Schema::create('career_degree', function (Blueprint $table) {
            $table->string('degree_id');
            $table->string('career_id');
            $table->unsignedSmallInteger('position');
            $table->primary(['degree_id', 'career_id']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
            $table->foreign('career_id')->references('id')->on('careers')->cascadeOnDelete();
        });

        Schema::create('high_schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->index('city');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('high_schools');
        Schema::dropIfExists('career_degree');
        Schema::dropIfExists('college_degree');
        Schema::dropIfExists('degrees');
        Schema::dropIfExists('careers');
        Schema::dropIfExists('colleges');
    }
};
