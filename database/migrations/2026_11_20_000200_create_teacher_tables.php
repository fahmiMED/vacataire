<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vacataires, attributions, dérogations, incidents et contrats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('matricule', 30)->unique();
            $table->string('title', 20)->nullable();            // Dr, Pr, M., Mme
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 1)->nullable();            // M / F
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('nationality')->nullable();
            $table->string('id_number', 50)->nullable();        // CNI / passeport
            $table->string('highest_degree')->nullable();
            $table->string('speciality')->nullable();
            $table->string('employer')->nullable();             // employeur principal
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();         // RIB / IBAN
            $table->text('address')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();  // taux horaire spécifique
            $table->string('status', 20)->default('active');    // active | inactive | blacklisted
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('department_teacher', function (Blueprint $table) {
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->primary(['department_id', 'teacher_id']);
        });

        // Dérogation : augmenter la limite de groupes d'un vacataire pour une année
        Schema::create('limit_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('max_groups');
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['teacher_id', 'academic_year_id']);
        });

        Schema::create('assignments', function (Blueprint $table) {       // attributions
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('hours');
            $table->decimal('hourly_rate', 10, 2);
            $table->string('status', 20)->default('proposed'); // proposed | confirmed | cancelled
            $table->foreignId('renewed_from_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['teacher_id', 'semester_id']);
        });

        // Erreurs / fautes : une faute "bloquante" empêche la reconduction
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->nullOnDelete();
            $table->date('occurred_on');
            $table->string('type', 30);                         // absence, grading, behaviour, late_grades, other
            $table->string('severity', 10)->default('minor');   // minor | major
            $table->boolean('blocks_renewal')->default(false);
            $table->text('description');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->date('issued_on');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('total_hours');
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 5)->default('DJF');
            $table->string('language', 2)->default('fr');
            $table->json('snapshot');                           // copie figée des attributions et du vacataire
            $table->string('status', 20)->default('draft');     // draft | signed | cancelled
            $table->date('signed_on')->nullable();
            $table->string('signed_file')->nullable();          // scan du contrat signé
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('limit_exceptions');
        Schema::dropIfExists('department_teacher');
        Schema::dropIfExists('teachers');
    }
};
