<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Program;
use App\Models\Semester;
use App\Models\StudentGroup;
use Illuminate\Http\Request;

/** Matrice groupes × matières pour repérer les cours vacants. */
class CoverageController extends Controller
{
    public function index(Request $request)
    {
        $semester = $this->selectedSemester($request);
        $programs = Program::orderBy('code')->get();
        $programId = $request->integer('program_id') ?: $programs->first()?->id;
        $level = $request->input('level');
        $blocks = collect();
        $total = 0;
        $covered = 0;

        if ($semester && $programId) {
            $groups = StudentGroup::where('academic_year_id', $semester->academic_year_id)->where('program_id', $programId)
                ->when($level, fn ($q) => $q->where('level', $level))->get();
            $courses = Course::where('program_id', $programId)->where('semester_number', $semester->number)
                ->when($level, fn ($q) => $q->where('level', $level))->orderBy('code')->get();
            $assignments = Assignment::with('teacher')->where('semester_id', $semester->id)->where('status', '!=', 'cancelled')
                ->whereIn('student_group_id', $groups->pluck('id'))->get()
                ->keyBy(fn ($a) => $a->student_group_id.'-'.$a->course_id);

            foreach (Program::LEVELS as $lvl) {
                $lvlGroups = $groups->where('level', $lvl)->sortBy(fn ($g) => sprintf('%05s', preg_replace('/\D/', '', $g->name) ?: $g->name));
                $lvlCourses = $courses->where('level', $lvl);
                if ($lvlGroups->isEmpty() || $lvlCourses->isEmpty()) {
                    continue;
                }
                $blocks->push(['level' => $lvl, 'groups' => $lvlGroups, 'courses' => $lvlCourses]);
                $total += $lvlGroups->count() * $lvlCourses->count();
                foreach ($lvlGroups as $g) {
                    foreach ($lvlCourses as $c) {
                        $covered += $assignments->has($g->id.'-'.$c->id) ? 1 : 0;
                    }
                }
            }
        }

        return view('coverage', [
            'semester' => $semester, 'semesters' => Semester::forSelect(), 'programs' => $programs,
            'programId' => $programId, 'level' => $level, 'blocks' => $blocks,
            'assignments' => $assignments ?? collect(), 'total' => $total, 'covered' => $covered,
        ]);
    }
}
