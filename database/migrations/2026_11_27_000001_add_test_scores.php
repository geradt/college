<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SAT, ACT and CLT: whether each college needs a score, and the national
 * test calendar the plan page matches against a student's deadlines.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            // required | optional | not_required; null when we don't know
            $table->string('test_policy', 20)->nullable()->after('rolling_admission');
        });

        // One row per national test date. Dates are the same for every
        // college, so they don't hang off one. A deadline or score date the
        // test maker hasn't published yet is null.
        Schema::create('test_dates', function (Blueprint $table) {
            $table->string('test', 10); // sat | act | clt
            $table->date('test_on');
            $table->date('register_by')->nullable();
            $table->date('late_register_by')->nullable();
            $table->date('scores_by')->nullable();
            $table->string('note', 160)->nullable();
            $table->string('source_url', 255)->nullable();
            $table->timestamps();
            $table->primary(['test', 'test_on']);
            $table->index('test_on');
        });

        // The "Check your Bright Futures eligibility" task becomes "Get an
        // SAT, ACT or CLT score". A tick on the old task doesn't mean the
        // student has a score, so it isn't carried over.
        DB::table('user_plan_tasks')->where('task', 'bright')->delete();
    }

    public function down(): void
    {
        DB::table('user_plan_tasks')->where('task', 'test')->delete();
        Schema::dropIfExists('test_dates');
        Schema::table('colleges', function (Blueprint $table) {
            $table->dropColumn('test_policy');
        });
    }
};
