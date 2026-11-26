<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a career's pay figures cover: FL for Florida statewide, or US for
 * the national figure, used only where BLS publishes no Florida wage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('careers', function (Blueprint $table) {
            $table->char('pay_area', 2)->nullable()->after('pay_year');
        });
    }

    public function down(): void
    {
        Schema::table('careers', function (Blueprint $table) {
            $table->dropColumn('pay_area');
        });
    }
};
