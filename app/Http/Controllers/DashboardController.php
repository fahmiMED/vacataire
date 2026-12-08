<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Contract;
use App\Models\Course;
use App\Models\Department;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\StudentGroup;
use App\Models\Teacher;

class DashboardController extends Controller
{
    public function index()
    {
        $semester = Semester::current();
        $stats = ['teachers' => Teacher::where('status', 'active')->count(), 'assignments' => 0, 'vacant' => 0, 'contracts' => 0];
        $alerts = [];
        $byDepartment = collect();

        if ($semester) {
            $assignments = Assignment::with('teacher.limitExceptions', 'group.program.department')
                ->where('semester_id', $semester->id)->where('status', '!=', 'cancelled')->get();
            $stats['assignments'] = $assignments->count();
            $stats['contracts'] = Contract::where('semester_id', $semester->id)->where('status', '!=', 'cancelled')->count();

            // Cours vacants = (groupes × matières du semestre) sans attribution
            $groups = StudentGroup::where('academic_year_id', $semester->academic_year_id)->get();
            $courses = Course::where('semester_number', $semester->number)->get()->groupBy(fn ($c) => $c->program_id.'|'.$c->level);
            $slots = $groups->sum(fn ($g) => $courses->get($g->program_id.'|'.$g->level)?->count() ?? 0);
            $covered = $assignments->map(fn ($a) => $a->student_group_id.'-'.$a->course_id)->unique()->count();
            $stats['vacant'] = max(0, $slots - $covered);

            // Alertes de charge
            $atLimit = 0;
            foreach ($assignments->groupBy('teacher_id') as $items) {
                $teacher = $items->first()->teacher;
                $count = $items->pluck('student_group_id')->unique()->count();
                $max = $teacher->maxGroupsFor($semester->academic_year_id);
                if ($count > $max) {
                    $alerts[] = ['danger', __('app.dashboard.alert_over_limit', ['name' => $teacher->full_name, 'count' => $count, 'max' => $max]), route('teachers.show', $teacher)];
                } elseif ($count === $max) {
                    $atLimit++;
                }
            }
            if ($atLimit) {
                $alerts[] = ['info', __('app.dashboard.alert_at_limit', ['count' => $atLimit]), route('teachers.index')];
            }
            $proposed = $assignments->where('status', 'proposed')->count();
            if ($proposed) {
                $alerts[] = ['warning', __('app.dashboard.alert_proposed', ['count' => $proposed]), route('assignments.index', ['semester_id' => $semester->id, 'status' => 'proposed'])];
            }
            $withContract = Contract::where('semester_id', $semester->id)->where('status', '!=', 'cancelled')->pluck('teacher_id');
            $toContract = $assignments->where('status', 'confirmed')->pluck('teacher_id')->unique()->diff($withContract)->count();
            if ($toContract) {
                $alerts[] = ['warning', __('app.dashboard.alert_to_contract', ['count' => $toContract]), route('contracts.index', ['semester_id' => $semester->id])];
            }
            foreach ($assignments->pluck('teacher')->unique('id') as $teacher) {
                if ($teacher->blockingIncidentsFor($semester->academicYear)->isNotEmpty()) {
                    $alerts[] = ['danger', __('app.dashboard.alert_blocking', ['name' => $teacher->full_name]), route('teachers.show', $teacher)];
                }
            }

            $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
            usort($alerts, fn ($a, $b) => $order[$a[0]] <=> $order[$b[0]]);

            $byDepartment = $assignments->groupBy(fn ($a) => $a->group->program->department->id)->map(fn ($items) => [
                'name' => $items->first()->group->program->department->name,
                'teachers' => $items->pluck('teacher_id')->unique()->count(),
                'assignments' => $items->count(),
                'hours' => $items->sum('hours'),
            ])->values();
        }

        $setup = [
            'settings' => [Setting::get('signatory_name') || Setting::get('logo_path'), route('settings.edit')],
            'year' => [AcademicYear::exists(), route('years.index')],
            'departments' => [Department::exists(), route('departments.index')],
            'programs' => [Program::exists(), route('programs.index')],
            'groups' => [StudentGroup::exists(), route('groups.index')],
            'courses' => [Course::exists(), route('courses.index')],
            'teachers' => [Teacher::exists(), route('teachers.index')],
            'assignments' => [Assignment::exists(), route('assignments.index')],
            'contracts' => [Contract::exists(), route('contracts.index')],
        ];

        return view('dashboard', compact('semester', 'stats', 'alerts', 'byDepartment', 'setup'));
    }
}
