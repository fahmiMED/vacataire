<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Services\RenewalService;
use Illuminate\Http\Request;

class RenewalController extends Controller
{
    public function __construct(private RenewalService $renewal) {}

    public function index(Request $request)
    {
        $semesters = Semester::forSelect();
        $current = Semester::current();
        $source = $request->filled('source_id') ? $semesters->firstWhere('id', $request->integer('source_id')) : null;
        $target = $request->filled('target_id') ? $semesters->firstWhere('id', $request->integer('target_id')) : null;

        // Suggestion par défaut : semestre précédent -> semestre en cours
        $defaultTarget = $current;
        $defaultSource = $current ? $semesters->first(fn ($s) => $current->number === 2
            ? ($s->academic_year_id === $current->academic_year_id && $s->number === 1)
            : ($s->academicYear->label < $current->academicYear->label && $s->number === 2)) : null;

        $rows = null;
        if ($source && $target) {
            if ($source->id === $target->id) {
                return redirect()->route('renewal.index')->with('error', __('app.renewal.same_semester'));
            }
            $rows = $this->renewal->preview($source, $target);
        }

        return view('renewal.index', compact('semesters', 'source', 'target', 'rows', 'defaultSource', 'defaultTarget'));
    }

    public function apply(Request $request)
    {
        $data = $request->validate([
            'source_id' => 'required|exists:semesters,id',
            'target_id' => 'required|exists:semesters,id|different:source_id',
            'lines' => 'array',
            'lines.*.selected' => 'nullable',
            'lines.*.course_id' => 'nullable|integer',
        ]);
        $lines = collect($data['lines'] ?? [])->filter(fn ($l) => ! empty($l['selected']))
            ->map(fn ($l, $id) => ['source_id' => (int) $id, 'course_id' => $l['course_id'] ?? null])->values()->all();

        $result = $this->renewal->apply(Semester::find($data['source_id']), Semester::find($data['target_id']), $lines, $request->user()->id);

        return redirect()->route('assignments.index', ['semester_id' => $data['target_id'], 'status' => 'proposed'])
            ->with('success', __('app.renewal.result', ['created' => $result['created']]))
            ->with('skipped', $result['skipped']);
    }
}
