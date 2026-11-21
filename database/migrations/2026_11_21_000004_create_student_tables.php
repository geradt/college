<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The student profile on top of Laravel's users table, plus their saved
 * lists and plan progress.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // required at registration; nullable so deleting a school keeps the student
            $table->foreignId('high_school_id')->nullable()->constrained()->nullOnDelete();
            // set only when the student lives in a different town from their school
            $table->foreignId('home_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->unsignedSmallInteger('grad_year')->nullable();
            $table->string('plan_degree_id', 40)->nullable();
            $table->boolean('notify_deadlines')->default(true);
            $table->boolean('notify_open_houses')->default(true);
            $table->boolean('notify_digest')->default(false);

            $table->foreign('plan_degree_id')->references('id')->on('degrees')->nullOnDelete();
        });

        Schema::create('saved_colleges', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('college_id', 40);
            $table->timestamps();
            $table->primary(['user_id', 'college_id']);
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
        });

        Schema::create('saved_degrees', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('degree_id', 40);
            $table->timestamps();
            $table->primary(['user_id', 'degree_id']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
        });

        // A row means the task was ticked while degree_id was the plan, so
        // switching plans and back restores that plan's progress. Task text
        // lives in Plan.vue.
        Schema::create('user_plan_tasks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('degree_id', 40);
            $table->string('task', 20); // bright | visit | courses | talk | apply
            $table->timestamp('completed_at');
            $table->primary(['user_id', 'degree_id', 'task']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_plan_tasks');
        Schema::dropIfExists('saved_degrees');
        Schema::dropIfExists('saved_colleges');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['plan_degree_id']);
            $table->dropConstrainedForeignId('home_city_id');
            $table->dropConstrainedForeignId('high_school_id');
            $table->dropColumn(['grad_year', 'plan_degree_id', 'notify_deadlines', 'notify_open_houses', 'notify_digest']);
        });
    }
};
