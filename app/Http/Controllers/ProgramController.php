<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    public function index(Request $request)
    {
        $year = AcademicYear::current();
        $programs = Program::with('department')
            ->withCount(['courses', 'groups' => fn ($q) => $q->where('academic_year_id', $year?->id)])
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')))
            ->orderBy('code')->get();
        $departments = Department::orderBy('code')->get();

        return view('programs.index', compact('programs', 'departments'));
    }

    public function create(Request $request)
    {
        return view('programs.form', ['program' => new Program(['department_id' => $request->integer('department_id') ?: null]), 'departments' => Department::orderBy('code')->get()]);
    }

    public function store(Request $request)
    {
        Program::create($this->validated($request));

        return redirect()->route('programs.index')->with('success', __('app.saved'));
    }

    public function edit(Program $program)
    {
        return view('programs.form', ['program' => $program, 'departments' => Department::orderBy('code')->get()]);
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->validated($request, $program));

        return redirect()->route('programs.index')->with('success', __('app.saved'));
    }

    public function destroy(Program $program)
    {
        if ($program->groups()->exists() || $program->courses()->exists()) {
            return back()->with('error', __('app.cannot_delete_used'));
        }
        $program->delete();

        return back()->with('success', __('app.deleted'));
    }

    private function validated(Request $request, ?Program $program = null): array
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'code' => ['required', 'string', 'max:20', Rule::unique('programs')->ignore($program)],
            'name_fr' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);
        $data['code'] = mb_strtoupper($data['code']);

        return $data;
    }
}
