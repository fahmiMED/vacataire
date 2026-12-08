<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $programs = Program::orderBy('code')->get();
        $courses = Course::with(['program', 'followUp'])
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->input('level')))
            ->when($request->filled('semester_number'), fn ($q) => $q->where('semester_number', $request->integer('semester_number')))
            ->get()
            ->sortBy(fn ($c) => sprintf('%s|%d|%d|%s', $c->program->code, array_search($c->level, Program::LEVELS), $c->semester_number, $c->code));

        return view('courses.index', compact('programs', 'courses'));
    }

    public function create(Request $request)
    {
        $course = new Course($request->only('program_id', 'level', 'semester_number') + ['hours' => 30]);

        return view('courses.form', $this->formData($course));
    }

    public function store(Request $request)
    {
        Course::create($this->validated($request));

        return redirect()->route('courses.index', $request->only('program_id', 'level'))->with('success', __('app.saved'));
    }

    public function edit(Course $course)
    {
        return view('courses.form', $this->formData($course));
    }

    public function update(Request $request, Course $course)
    {
        $course->update($this->validated($request, $course));

        return redirect()->route('courses.index', ['program_id' => $course->program_id, 'level' => $course->level])->with('success', __('app.saved'));
    }

    public function destroy(Course $course)
    {
        if (\App\Models\Assignment::where('course_id', $course->id)->exists()) {
            return back()->with('error', __('app.cannot_delete_used'));
        }
        $course->delete();

        return back()->with('success', __('app.deleted'));
    }

    private function formData(Course $course): array
    {
        return [
            'course' => $course,
            'programs' => Program::orderBy('code')->get(),
            'followUps' => Course::with('program')->where('semester_number', 2)->orderBy('code')->get(),
        ];
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'level' => ['required', Rule::in(Program::LEVELS)],
            'semester_number' => 'required|in:1,2',
            'code' => ['required', 'string', 'max:30', Rule::unique('courses')->ignore($course)->where('program_id', $request->input('program_id'))],
            'name_fr' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'hours' => 'required|integer|min:1|max:500',
            'follow_up_course_id' => 'nullable|exists:courses,id',
        ]);
        $data['code'] = mb_strtoupper($data['code']);
        if ((int) $data['semester_number'] === 2) {
            $data['follow_up_course_id'] = null;
        }

        return $data;
    }
}
