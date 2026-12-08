<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Semester;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        return view('incidents.index', [
            'incidents' => Incident::with(['teacher', 'semester.academicYear', 'reporter'])
                ->when($request->boolean('blocking'), fn ($q) => $q->where('blocks_renewal', true))
                ->latest('occurred_on')->paginate(30)->withQueryString(),
            'teachers' => Teacher::orderBy('last_name')->get(),
            'semesters' => Semester::forSelect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'occurred_on' => 'required|date',
            'type' => ['required', Rule::in(Incident::TYPES)],
            'severity' => 'required|in:minor,major',
            'blocks_renewal' => 'nullable|boolean',
            'description' => 'required|string|max:5000',
        ]);
        Incident::create($data + ['blocks_renewal' => $request->boolean('blocks_renewal'), 'reported_by' => $request->user()->id]);

        return back()->with('success', __('app.saved'));
    }

    public function destroy(Incident $incident)
    {
        $incident->delete();

        return back()->with('success', __('app.deleted'));
    }
}
