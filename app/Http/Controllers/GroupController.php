<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Program;
use App\Models\StudentGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index(Request $request)
    {
        $years = AcademicYear::orderByDesc('label')->get();
        $yearId = $request->integer('academic_year_id') ?: AcademicYear::current()?->id;
        $programs = Program::with('department')->orderBy('code')->get();

        $groups = StudentGroup::with('program.department')->withCount(['assignments' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->where('academic_year_id', $yearId)
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->input('level')))
            ->get()
            ->sortBy(fn ($g) => sprintf('%s|%d|%05s', $g->program->code, array_search($g->level, Program::LEVELS), preg_replace('/\D/', '', $g->name) ?: $g->name));

        return view('groups.index', compact('years', 'yearId', 'programs', 'groups'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        StudentGroup::create($data);

        return back()->with('success', __('app.saved'));
    }

    /** Création en série : ex. 6 groupes G1..G6 pour COMPTA L1. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'program_id' => 'required|exists:programs,id',
            'level' => ['required', Rule::in(Program::LEVELS)],
            'count' => 'required|integer|min:1|max:30',
            'prefix' => 'nullable|string|max:10',
            'student_count' => 'nullable|integer|min:0|max:1000',
        ]);
        $prefix = $data['prefix'] ?: 'G';
        $created = 0;
        $i = 1;
        while ($created < $data['count'] && $i < 200) {
            $group = StudentGroup::firstOrCreate(
                ['program_id' => $data['program_id'], 'academic_year_id' => $data['academic_year_id'], 'level' => $data['level'], 'name' => $prefix.$i],
                ['student_count' => $data['student_count'] ?? null]
            );
            if ($group->wasRecentlyCreated) {
                $created++;
            }
            $i++;
        }

        return back()->with('success', __('app.groups.bulk_done', ['count' => $created]));
    }

    /** Copie la structure des groupes d'une année vers une autre. */
    public function copy(Request $request)
    {
        $data = $request->validate([
            'from_year' => 'required|exists:academic_years,id',
            'to_year' => 'required|exists:academic_years,id|different:from_year',
        ]);
        $created = 0;
        foreach (StudentGroup::where('academic_year_id', $data['from_year'])->get() as $g) {
            $new = StudentGroup::firstOrCreate(
                ['program_id' => $g->program_id, 'academic_year_id' => $data['to_year'], 'level' => $g->level, 'name' => $g->name],
                ['student_count' => $g->student_count]
            );
            $created += $new->wasRecentlyCreated ? 1 : 0;
        }

        return redirect()->route('groups.index', ['academic_year_id' => $data['to_year']])
            ->with('success', __('app.groups.copy_done', ['count' => $created]));
    }

    public function edit(StudentGroup $group)
    {
        return view('groups.edit', ['group' => $group, 'programs' => Program::orderBy('code')->get(), 'years' => AcademicYear::orderByDesc('label')->get()]);
    }

    public function update(Request $request, StudentGroup $group)
    {
        $group->update($this->validated($request, $group));

        return redirect()->route('groups.index', ['academic_year_id' => $group->academic_year_id])->with('success', __('app.saved'));
    }

    public function destroy(StudentGroup $group)
    {
        if ($group->assignments()->exists()) {
            return back()->with('error', __('app.cannot_delete_used'));
        }
        $group->delete();

        return back()->with('success', __('app.deleted'));
    }

    private function validated(Request $request, ?StudentGroup $group = null): array
    {
        return $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'program_id' => 'required|exists:programs,id',
            'level' => ['required', Rule::in(Program::LEVELS)],
            'name' => ['required', 'string', 'max:30', Rule::unique('student_groups')->ignore($group)
                ->where(fn ($q) => $q->where('program_id', $request->input('program_id'))
                    ->where('academic_year_id', $request->input('academic_year_id'))->where('level', $request->input('level')))],
            'student_count' => 'nullable|integer|min:0|max:1000',
        ]);
    }
}
