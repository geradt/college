<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The things students browse: campuses, degrees, careers, and the high
 * schools they pick at registration. Catalog ids are slugs used in URLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Anything we look up and might not find is nullable. The app shows
        // "Unknown" for a null fact instead of hiding the row. Names, keys and
        // the main campus point stay required: a college can't be listed or
        // mapped without them.
        Schema::create('colleges', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 120);
            $table->string('short_name', 20);
            $table->string('sector_id', 40);
            $table->string('city', 80); // display only; region comes from the county
            $table->unsignedTinyInteger('county_id');
            $table->string('street', 120)->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            // null when no confident figure was found; the app shows Unknown
            $table->unsignedInteger('enrollment')->nullable();
            $table->unsignedInteger('undergrad_enrollment')->nullable();
            $table->string('setting', 40)->nullable();
            // Tuition plus required fees, full-time undergrad, whole dollars a
            // year. Private schools charge everyone the same, so both match.
            $table->unsignedInteger('tuition_in_state')->nullable();
            $table->unsignedInteger('tuition_out_of_state')->nullable();
            $table->string('tuition_year', 7)->nullable(); // academic year, e.g. 2025-26
            $table->string('net_price_calculator_url', 255)->nullable();
            $table->decimal('admit_rate', 4, 1)->nullable(); // percent; null when open admission
            $table->decimal('avg_gpa', 3, 2)->nullable();
            $table->boolean('open_admission')->default(false);
            // Applications reviewed as they arrive. Explains a college with no deadlines.
            $table->boolean('rolling_admission')->default(false);
            $table->text('vibe');
            $table->text('housing')->nullable();
            $table->timestamps();

            $table->foreign('sector_id')->references('id')->on('sectors');
            $table->foreign('county_id')->references('id')->on('counties');
        });

        // Branch campuses, listed on the college page. The main campus lives on
        // `colleges` itself and is the only one on the map.
        Schema::create('college_campuses', function (Blueprint $table) {
            $table->id();
            $table->string('college_id', 40);
            $table->string('name', 120);
            $table->string('street', 120);
            $table->string('city', 80); // display only; region comes from the county
            $table->unsignedTinyInteger('county_id');
            $table->string('zip', 10);
            $table->string('phone', 20)->nullable();
            $table->decimal('lat', 9, 6)->nullable(); // not mapped; null when no geocoder knows the address
            $table->decimal('lon', 9, 6)->nullable();
            $table->unsignedTinyInteger('position');
            $table->timestamps();

            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
            $table->foreign('county_id')->references('id')->on('counties');
        });

        Schema::create('degrees', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 120);
            $table->string('credential_code', 12);
            $table->string('field_id', 40);
            $table->string('duration_label', 40)->nullable();
            $table->unsignedSmallInteger('duration_min_months')->nullable();
            $table->unsignedSmallInteger('duration_max_months')->nullable();
            $table->text('why');
            $table->timestamps();

            $table->foreign('credential_code')->references('code')->on('credentials');
            $table->foreign('field_id')->references('id')->on('fields');
        });

        Schema::create('careers', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('title', 120);
            // BLS occupation code, e.g. 29-1141. Pay comes from the BLS
            // Occupational Employment and Wage Statistics for Florida. The
            // four pay columns are null together where BLS publishes no
            // Florida annual wage.
            $table->char('soc_code', 7)->unique();
            $table->unsignedInteger('pay_low')->nullable(); // 25th percentile
            $table->unsignedInteger('pay_median')->nullable(); // 50th percentile
            $table->unsignedInteger('pay_high')->nullable(); // 75th percentile
            $table->unsignedSmallInteger('pay_year')->nullable(); // survey year, e.g. 2025
            $table->string('outlook_id', 40)->nullable();
            $table->string('outlook_note', 60)->nullable();
            $table->text('description');
            $table->text('day_description');
            $table->timestamps();

            $table->foreign('outlook_id')->references('id')->on('outlooks');
        });

        // district_number + school_number is FLDOE's own id for a school.
        // Seeders upsert on it so a school's id, which users point at, never
        // changes. county_id equals district_number except in districts 81,
        // 85 and 86, which are college-run. A student's home is their school.
        Schema::create('high_schools', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('district_number');
            $table->char('school_number', 4);
            $table->string('name', 120);
            $table->string('city', 80); // display only; region comes from the county
            $table->unsignedTinyInteger('county_id');
            $table->decimal('lat', 9, 6);
            $table->decimal('lon', 9, 6);
            $table->timestamps();
            $table->unique(['district_number', 'school_number']);
            $table->foreign('county_id')->references('id')->on('counties');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('high_schools');
        Schema::dropIfExists('careers');
        Schema::dropIfExists('degrees');
        Schema::dropIfExists('college_campuses');
        Schema::dropIfExists('colleges');
    }
};
