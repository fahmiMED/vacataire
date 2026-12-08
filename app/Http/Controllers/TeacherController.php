<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $semester = Semester::current();
        $teachers = Teacher::with(['departments', 'limitExceptions'])
            ->withCount(['assignments as current_groups' => fn ($q) => $q->where('semester_id', $semester?->id)
                ->where('status', '!=', 'cancelled')->select(\Illuminate\Support\Facades\DB::raw('count(distinct student_group_id)'))])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($w) => $w->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)
                    ->orWhere('matricule', 'like', $term)->orWhere('speciality', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->filled('department_id'), fn ($q) => $q->whereHas('departments', fn ($d) => $d->where('departments.id', $request->integer('department_id'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(25)->withQueryString();

        return view('teachers.index', ['teachers' => $teachers, 'semester' => $semester, 'departments' => Department::orderBy('code')->get()]);
    }

    public function create()
    {
        $next = 'VAC-'.str_pad((string) ((Teacher::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

        return view('teachers.form', ['teacher' => new Teacher(['matricule' => $next, 'status' => 'active']), 'departments' => Department::orderBy('code')->get()]);
    }

    public function store(Request $request)
    {
        $teacher = Teacher::create($this->validated($request));
        $teacher->departments()->sync($request->input('departments', []));

        return redirect()->route('teachers.show', $teacher)->with('success', __('app.saved'));
    }

    public function show(Teacher $teacher)
    {
        $teacher->load(['departments', 'limitExceptions.academicYear', 'limitExceptions.approver', 'incidents.semester.academicYear', 'contracts.semester.academicYear']);
        $semester = Semester::current();
        $history = $teacher->assignments()->with(['semester.academicYear', 'group.program', 'course'])
            ->get()->sortByDesc(fn ($a) => $a->semester->academicYear->label.$a->semester->number)
            ->groupBy(fn ($a) => $a->semester->label);
        $load = $semester ? count($teacher->groupIdsIn($semester)) : 0;
        $max = $semester ? $teacher->maxGroupsFor($semester->academic_year_id) : (int) Setting::get('default_max_groups', 3);
        $blocking = $semester ? $teacher->blockingIncidentsFor($semester->academicYear) : collect();

        return view('teachers.show', [
            'teacher' => $teacher, 'semester' => $semester, 'history' => $history, 'load' => $load, 'max' => $max,
            'blocking' => $blocking, 'years' => AcademicYear::orderByDesc('label')->get(), 'semesters' => Semester::forSelect(),
        ]);
    }

    public function edit(Teacher $teacher)
    {
        return view('teachers.form', ['teacher' => $teacher->load('departments'), 'departments' => Department::orderBy('code')->get()]);
    }

    public function update(Request $request, Teacher $teacher)
    {
        $teacher->update($this->validated($request, $teacher));
        $teacher->departments()->sync($request->input('departments', []));

        return redirect()->route('teachers.show', $teacher)->with('success', __('app.saved'));
    }

    public function destroy(Teacher $teacher)
    {
        if ($teacher->assignments()->exists() || $teacher->contracts()->exists()) {
            return back()->with('error', __('app.cannot_delete_used'));
        }
        $teacher->delete();

        return redirect()->route('teachers.index')->with('success', __('app.deleted'));
    }

    private function validated(Request $request, ?Teacher $teacher = null): array
    {
        $data = $request->validate([
            'matricule' => ['required', 'string', 'max:30', Rule::unique('teachers')->ignore($teacher)],
            'title' => 'nullable|string|max:20',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'gender' => 'nullable|in:M,F',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'nationality' => 'nullable|string|max:255',
            'id_number' => 'nullable|string|max:50',
            'highest_degree' => 'nullable|string|max:255',
            'speciality' => 'nullable|string|max:255',
            'employer' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'hourly_rate' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(Teacher::STATUSES)],
            'notes' => 'nullable|string|max:5000',
            'departments' => 'array',
            'departments.*' => 'exists:departments,id',
        ]);
        unset($data['departments']);

        return $data;
    }
}
