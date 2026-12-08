<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Department;
use App\Models\Program;
use App\Models\Semester;
use App\Models\StudentGroup;
use App\Models\Teacher;
use App\Models\User;

/** Petit jeu de données : 1 département, 1 filière, 2 années, 6 groupes de L1, matières S1/S2. */
trait Fixtures
{
    protected User $admin;
    protected AcademicYear $year;
    protected AcademicYear $nextYear;
    protected Semester $s1;
    protected Semester $s2;
    protected Semester $nextS1;
    protected Program $program;
    protected array $groups = [];
    protected array $nextGroups = [];
    protected Course $cpt101;
    protected Course $eco101;
    protected Course $cpt102;

    protected function buildFixtures(): void
    {
        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@a.test', 'password' => 'secret123', 'role' => 'admin']);
        $this->year = AcademicYear::create(['label' => '2026-2027', 'start_date' => '2026-10-01', 'end_date' => '2027-07-15']);
        $this->nextYear = AcademicYear::create(['label' => '2027-2028']);
        $this->s1 = Semester::create(['academic_year_id' => $this->year->id, 'number' => 1, 'start_date' => '2026-10-01', 'end_date' => '2027-02-15']);
        $this->s2 = Semester::create(['academic_year_id' => $this->year->id, 'number' => 2]);
        $this->nextS1 = Semester::create(['academic_year_id' => $this->nextYear->id, 'number' => 1]);
        $this->s1->makeCurrent();

        $dep = Department::create(['code' => 'FC', 'name_fr' => 'Finance & Comptabilité', 'name_ar' => 'المالية والمحاسبة']);
        $this->program = Program::create(['department_id' => $dep->id, 'code' => 'COMPTA', 'name_fr' => 'Comptabilité']);
        for ($i = 1; $i <= 6; $i++) {
            $this->groups[$i] = StudentGroup::create(['program_id' => $this->program->id, 'academic_year_id' => $this->year->id, 'level' => 'L1', 'name' => 'G'.$i]);
            $this->nextGroups[$i] = StudentGroup::create(['program_id' => $this->program->id, 'academic_year_id' => $this->nextYear->id, 'level' => 'L1', 'name' => 'G'.$i]);
        }
        $this->cpt102 = Course::create(['program_id' => $this->program->id, 'level' => 'L1', 'semester_number' => 2, 'code' => 'CPT102', 'name_fr' => 'Comptabilité II', 'hours' => 45]);
        $this->cpt101 = Course::create(['program_id' => $this->program->id, 'level' => 'L1', 'semester_number' => 1, 'code' => 'CPT101', 'name_fr' => 'Comptabilité I', 'name_ar' => 'المحاسبة 1', 'hours' => 45, 'follow_up_course_id' => $this->cpt102->id]);
        $this->eco101 = Course::create(['program_id' => $this->program->id, 'level' => 'L1', 'semester_number' => 1, 'code' => 'ECO101', 'name_fr' => 'Microéconomie', 'hours' => 30]);
    }

    protected function teacher(array $attrs = []): Teacher
    {
        static $n = 0;
        $n++;

        return Teacher::create($attrs + ['matricule' => 'T'.$n, 'first_name' => 'Prénom'.$n, 'last_name' => 'Nom'.$n, 'status' => 'active', 'hourly_rate' => 5000]);
    }

    protected function assignPayload(Teacher $t, StudentGroup $g, Course $c, ?Semester $s = null, array $extra = []): array
    {
        return $extra + ['semester_id' => ($s ?? $this->s1)->id, 'teacher_id' => $t->id, 'student_group_id' => $g->id, 'course_id' => $c->id, 'status' => 'confirmed'];
    }
}
