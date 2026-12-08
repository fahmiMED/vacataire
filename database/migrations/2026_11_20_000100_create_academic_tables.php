<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Structure académique : paramètres, années, semestres, départements,
 * filières, groupes et cours (matières).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('label', 20)->unique();          // ex: 2026-2027
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');             // 1 ou 2
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->unique(['academic_year_id', 'number']);
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->string('head_name')->nullable();          // chef de département
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {       // filières
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->timestamps();
        });

        // "groups" est un mot réservé MySQL : on utilise student_groups
        Schema::create('student_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('level', 5);                         // L1, L2, L3, M1, M2
            $table->string('name', 30);                         // G1, G2 …
            $table->unsignedSmallInteger('student_count')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'academic_year_id', 'level', 'name'], 'groups_unique');
        });

        Schema::create('courses', function (Blueprint $table) {      // matières / modules
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('level', 5);
            $table->unsignedTinyInteger('semester_number');    // 1 ou 2
            $table->string('code', 30);
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
            $table->unsignedSmallInteger('hours')->default(30); // volume horaire par groupe
            $table->foreignId('follow_up_course_id')->nullable()->constrained('courses')->nullOnDelete(); // suite au S2
            $table->timestamps();
            $table->unique(['program_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
        Schema::dropIfExists('student_groups');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('settings');
    }
};
