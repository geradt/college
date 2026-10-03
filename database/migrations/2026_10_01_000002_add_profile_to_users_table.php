<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('high_school_id')->nullable()->constrained()->nullOnDelete();
            // Hometown normally comes from the high school; this covers students
            // who live in a different town.
            $table->string('home_override')->nullable();
            $table->string('grad_year', 4)->nullable();
            $table->string('plan_degree_id')->nullable();
            $table->json('plan_done')->nullable();
            $table->json('notify')->nullable();
            $table->foreign('plan_degree_id')->references('id')->on('degrees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['plan_degree_id']);
            $table->dropConstrainedForeignId('high_school_id');
            $table->dropColumn(['home_override', 'grad_year', 'plan_degree_id', 'plan_done', 'notify']);
        });
    }
};
