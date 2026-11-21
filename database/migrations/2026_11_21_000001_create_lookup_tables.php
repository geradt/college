<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Small reference tables the catalog points at. They change only on reseed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Kinds of school. Ids match the `sector` values in
        // docs/florida_colleges_sus_fcs_icuf.json. Colours stay in config.
        Schema::create('sectors', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('label', 40);
            $table->string('short_label', 20);
            $table->string('control', 10); // public | private
            $table->unsignedTinyInteger('position');
        });

        Schema::create('regions', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 40)->unique();
        });

        // id is the FLDOE district number (1 to 67, alphabetical), which is
        // also the county's school district.
        Schema::create('counties', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('name', 40)->unique();
            $table->char('fips_code', 5)->unique();
            $table->string('region_id', 40);
            $table->foreign('region_id')->references('id')->on('regions');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->unsignedTinyInteger('county_id');
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->foreign('county_id')->references('id')->on('counties');
            $table->unique(['name', 'county_id']);
        });

        Schema::create('fields', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 40)->unique();
            $table->unsignedTinyInteger('position');
        });

        Schema::create('credentials', function (Blueprint $table) {
            $table->string('code', 12)->primary();
            $table->string('name', 80);
            $table->string('level', 20); // certificate | associate | bachelor
            $table->unsignedSmallInteger('typical_months')->nullable();
        });

        Schema::create('outlooks', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('label', 40);
            $table->unsignedTinyInteger('rank'); // 0 is strongest
        });

        Schema::create('strength_metrics', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->string('label', 40);
            $table->string('note', 255);
            $table->unsignedTinyInteger('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strength_metrics');
        Schema::dropIfExists('outlooks');
        Schema::dropIfExists('credentials');
        Schema::dropIfExists('fields');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('counties');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('sectors');
    }
};
