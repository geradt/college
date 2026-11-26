<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BLS reports a few jobs' pay by the hour only. For those the annual figures
 * are hourly percentiles times 2,080 hours, and the app calls them estimates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('careers', function (Blueprint $table) {
            $table->boolean('pay_hourly')->default(false)->after('pay_area');
        });
    }

    public function down(): void
    {
        Schema::table('careers', function (Blueprint $table) {
            $table->dropColumn('pay_hourly');
        });
    }
};
