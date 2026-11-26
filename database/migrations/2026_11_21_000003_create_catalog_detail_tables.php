<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links between catalog rows, and the detail rows that hang off them.
 * Deleting a college or degree removes its links and details too.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Each college's own version of a degree, and the link between
        // colleges and degrees. One college can list several programs for
        // one degree, e.g. UCF's traditional and accelerated nursing tracks.
        Schema::create('college_programs', function (Blueprint $table) {
            $table->id();
            $table->string('college_id', 40);
            $table->string('degree_id', 40);
            $table->string('name', 160); // as the school names it, including any track
            $table->string('credential', 80); // as the school prints it, e.g. B.S.E.E.
            $table->string('department', 120)->nullable();
            $table->unsignedSmallInteger('credits')->nullable();
            $table->string('url', 255)->nullable();
            $table->text('description')->nullable();
            $table->boolean('online')->nullable(); // null when the school's file doesn't say
            $table->timestamps();
            $table->index(['degree_id', 'college_id']);
            $table->index('college_id');
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
        });

        // The app lists a degree's careers by title, so there is no order to store.
        Schema::create('career_degree', function (Blueprint $table) {
            $table->string('degree_id', 40);
            $table->string('career_id', 40);
            $table->primary(['degree_id', 'career_id']);
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
            $table->foreign('career_id')->references('id')->on('careers')->cascadeOnDelete();
        });

        // One degree leading into another, e.g. it-security-cert into it-security-as.
        Schema::create('degree_pathways', function (Blueprint $table) {
            $table->string('from_degree_id', 40);
            $table->string('to_degree_id', 40);
            $table->string('note', 255)->nullable();
            $table->primary(['from_degree_id', 'to_degree_id']);
            $table->foreign('from_degree_id')->references('id')->on('degrees')->cascadeOnDelete();
            $table->foreign('to_degree_id')->references('id')->on('degrees')->cascadeOnDelete();
        });

        Schema::create('degree_stories', function (Blueprint $table) {
            $table->id();
            $table->string('degree_id', 40);
            $table->string('person_name', 80);
            $table->string('hometown', 80);
            $table->string('college_id', 40)->nullable();
            $table->unsignedSmallInteger('grad_year')->nullable();
            $table->text('quote');
            $table->string('current_role', 160);
            $table->unsignedTinyInteger('position');
            $table->foreign('degree_id')->references('id')->on('degrees')->cascadeOnDelete();
            $table->foreign('college_id')->references('id')->on('colleges')->nullOnDelete();
        });

        Schema::create('college_strengths', function (Blueprint $table) {
            $table->string('college_id', 40);
            $table->string('metric_id', 20);
            $table->unsignedTinyInteger('score'); // 1 fair, 2 solid, 3 strong, 4 standout
            $table->primary(['college_id', 'metric_id']);
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
            $table->foreign('metric_id')->references('id')->on('strength_metrics')->cascadeOnDelete();
        });

        // Files live in S3: rows store a disk and object key, or a YouTube
        // link for a video tour. Exactly one of the two, enforced in the app.
        // Every photo carries its licence and source so the page can credit it.
        // A college's cover photo is its campus photo with the lowest position.
        Schema::create('college_media', function (Blueprint $table) {
            $table->id();
            $table->string('college_id', 40);
            $table->unsignedBigInteger('college_campus_id')->nullable(); // null for the main campus
            $table->string('kind', 20); // campus | dorm | town | video
            $table->string('disk', 20)->nullable();
            $table->string('path', 255)->nullable();
            $table->string('external_url', 255)->nullable();
            $table->string('mime_type', 60)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->string('caption', 120)->nullable();
            $table->string('credit', 120)->nullable();
            // CC0, Public domain, CC BY 4.0, CC BY-SA 3.0..., or Permission. Null for video.
            $table->string('license', 40)->nullable();
            $table->string('license_url', 255)->nullable();
            $table->string('source_url', 255)->nullable();
            $table->string('permission_note', 255)->nullable(); // who said yes, and when
            $table->unsignedTinyInteger('position');
            $table->timestamps();
            $table->unique(['disk', 'path']);
            $table->index(['college_id', 'kind', 'position']);
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
            $table->foreign('college_campus_id')->references('id')->on('college_campuses')->cascadeOnDelete();
        });

        Schema::create('college_deadlines', function (Blueprint $table) {
            $table->id();
            $table->string('college_id', 40);
            $table->string('entry_term', 10); // fall | spring | summer
            $table->unsignedSmallInteger('entry_year');
            $table->string('kind', 30); // early_decision | early_action | priority | regular | final
            // The college's own name for the date, or which round it is, e.g. Early Decision II.
            $table->string('label', 60)->nullable();
            $table->date('due_on');
            $table->string('source_url', 255)->nullable();
            // named by hand: the generated name passes MySQL's 64-character limit
            $table->unique(['college_id', 'entry_term', 'entry_year', 'kind', 'due_on'], 'college_deadlines_unique');
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
        });

        Schema::create('college_events', function (Blueprint $table) {
            $table->id();
            $table->string('college_id', 40);
            $table->string('kind', 20); // open_house | visit_day
            $table->string('title', 120);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('url', 255)->nullable();
            $table->index(['college_id', 'starts_at']);
            $table->foreign('college_id')->references('id')->on('colleges')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('college_events');
        Schema::dropIfExists('college_deadlines');
        Schema::dropIfExists('college_media');
        Schema::dropIfExists('college_strengths');
        Schema::dropIfExists('degree_stories');
        Schema::dropIfExists('degree_pathways');
        Schema::dropIfExists('career_degree');
        Schema::dropIfExists('college_programs');
    }
};
