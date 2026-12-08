<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Department;
use App\Models\LimitException;
use App\Models\Semester;
use App\Models\StudentGroup;
use App\Models\Teacher;
use App\Services\GroupLimitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function __construct(private GroupLimitService $limits) {}

    public function index(Request $request)
    {
        $semester = $this->selectedSemester($request);
        $assignments = $semester ? Assignment::with(['teacher', 'group.program.department', 'course', 'renewedFrom'])
            ->where('semester_id', $semester->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->integer('teacher_id')))
            ->when($request->filled('department_id'), fn ($q) => $q->whereHas('group.program', fn ($p) => $p->where('department_id', $request->integer('department_id'))))
            ->get()
            ->sortBy(fn ($a) => mb_strtolower($a->teacher->last_name.' '.$a->teacher->first_name).'|'.$a->group->label)
            : collect();

        return view('assignments.index', [
            'semester' => $semester,
            'semesters' => Semester::forSelect(),
            'assignments' => $assignments,
            'teachers' => Teacher::orderBy('last_name')->get(),
            'departments' => Department::orderBy('code')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $semester = $this->selectedSemester($request);
        $assignment = new Assignment([
            'semester_id' => $semester?->id,
            'teacher_id' => $request->integer('teacher_id') ?: null,
            'student_group_id' => $request->integer('student_group_id') ?: null,
            'course_id' => $request->integer('course_id') ?: null,
            'status' => 'proposed',
        ]);

        return view('assignments.form', $this->formData($assignment, $semester));
    }

    public function store(Request $request)
    {
        $data = $this->validateAndCheck($request);
        Assignment::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('assignments.index', ['semester_id' => $data['semester_id']])->with('success', __('app.saved'));
    }

    public function edit(Assignment $assignment)
    {
        return view('assignments.form', $this->formData($assignment, $assignment->semester()->with('academicYear')->first()));
    }

    public function update(Request $request, Assignment $assignment)
    {
        $data = $this->validateAndCheck($request, $assignment);
        $assignment->update($data);

        return redirect()->route('assignments.index', ['semester_id' => $data['semester_id']])->with('success', __('app.saved'));
    }

    public function destroy(Assignment $assignment)
    {
        $semesterId = $assignment->semester_id;
        $assignment->delete();

        return redirect()->route('assignments.index', ['semester_id' => $semesterId])->with('success', __('app.deleted'));
    }

    public function confirmMany(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        $count = Assignment::whereIn('id', $ids)->where('status', 'proposed')->update(['status' => 'confirmed']);

        return back()->with('success', __('app.assignments.confirmed_n', ['count' => $count]));
    }

    /** JSON : charge d'un vacataire pour un semestre (utilisé par le formulaire). */
    public function load(Request $request)
    {
        $teacher = Teacher::findOrFail($request->integer('teacher_id'));
        $semester = Semester::findOrFail($request->integer('semester_id'));
        $groupIds = $teacher->groupIdsIn($semester, $request->integer('except') ?: null);
        $max = $teacher->maxGroupsFor($semester->academic_year_id);

        return response()->json([
            'count' => count($groupIds),
            'max' => $max,
            'status' => $teacher->status,
            'groups' => StudentGroup::with('program')->whereIn('id', $groupIds)->get()->map->label,
            'message' => __('app.assignments.live_load', ['count' => count($groupIds), 'max' => $max]),
        ]);
    }

    private function formData(Assignment $assignment, ?Semester $semester): array
    {
        $groups = $semester
            ? StudentGroup::with('program.department')->where('academic_year_id', $semester->academic_year_id)->get()
                ->sortBy(fn ($g) => $g->label)->values()
            : collect();
        $courses = $semester
            ? Course::where('semester_number', $semester->number)->orderBy('code')->get()
            : collect();

        return [
            'assignment' => $assignment,
            'semester' => $semester,
            'semesters' => Semester::forSelect(),
            'teachers' => Teacher::with('departments')->where('status', 'active')
                ->orWhere('id', $assignment->teacher_id)->orderBy('last_name')->get(),
            'groups' => $groups,
            'coursesJson' => $courses->map(fn ($c) => [
                'id' => $c->id, 'key' => $c->program_id.'|'.$c->level, 'label' => $c->label, 'hours' => $c->hours,
            ])->values(),
            'groupsJson' => $groups->mapWithKeys(fn ($g) => [$g->id => $g->program_id.'|'.$g->level]),
        ];
    }

    /**
     * Validation + règles métier :
     *  - cohérence groupe / matière / semestre ;
     *  - pas deux enseignants sur le même cours d'un groupe ;
     *  - limite de groupes (avec dérogation possible).
     */
    private function validateAndCheck(Request $request, ?Assignment $assignment = null): array
    {
        $data = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'teacher_id' => 'required|exists:teachers,id',
            'student_group_id' => 'required|exists:student_groups,id',
            'course_id' => 'required|exists:courses,id',
            'hours' => 'nullable|integer|min:1|max:500',
            'hourly_rate' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(Assignment::STATUSES)],
            'notes' => 'nullable|string|max:2000',
            'grant_exception' => 'nullable|boolean',
            'exception_reason' => 'required_if:grant_exception,1|nullable|string|max:2000',
            'new_limit' => 'nullable|integer|min:1|max:20',
        ]);

        $semester = Semester::findOrFail($data['semester_id']);
        $teacher = Teacher::findOrFail($data['teacher_id']);
        $group = StudentGroup::findOrFail($data['student_group_id']);
        $course = Course::findOrFail($data['course_id']);

        if ($teacher->status !== 'active' && $teacher->id !== $assignment?->teacher_id) {
            throw ValidationException::withMessages(['teacher_id' => __('app.teacher_not_active')]);
        }
        if ($group->academic_year_id !== $semester->academic_year_id) {
            throw ValidationException::withMessages(['student_group_id' => __('app.group_year_mismatch')]);
        }
        if ($course->program_id !== $group->program_id || $course->level !== $group->level || $course->semester_number !== $semester->number) {
            throw ValidationException::withMessages(['course_id' => __('app.group_course_mismatch')]);
        }

        if ($data['status'] !== 'cancelled') {
            $taken = Assignment::with('teacher')->where('semester_id', $semester->id)->where('student_group_id', $group->id)
                ->where('course_id', $course->id)->where('status', '!=', 'cancelled')
                ->when($assignment, fn ($q) => $q->where('id', '!=', $assignment->id))->first();
            if ($taken) {
                throw ValidationException::withMessages(['course_id' => __('app.assignments.slot_taken', ['name' => $taken->teacher->full_name])]);
            }

            $check = $this->limits->check($teacher, $semester, $group->id, $assignment?->id);
            if ($check['exceeds']) {
                if (! $request->boolean('grant_exception')) {
                    throw ValidationException::withMessages(['grant_exception' => __('app.limit_exceeded', [
                        'name' => $teacher->full_name, 'after' => $check['after'], 'max' => $check['max'],
                    ])]);
                }
                LimitException::updateOrCreate(
                    ['teacher_id' => $teacher->id, 'academic_year_id' => $semester->academic_year_id],
                    ['max_groups' => max((int) ($data['new_limit'] ?? 0), $check['after']), 'reason' => $data['exception_reason'], 'approved_by' => $request->user()->id]
                );
            }
        }

        $data['hours'] ??= $course->hours;
        $data['hourly_rate'] ??= $teacher->effectiveHourlyRate();

        return collect($data)->except(['grant_exception', 'exception_reason', 'new_limit'])->all();
    }
}
