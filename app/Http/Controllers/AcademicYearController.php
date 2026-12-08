<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index()
    {
        $years = AcademicYear::with('semesters')->withCount('groups')->orderByDesc('label')->get();
        $suggested = $years->first()?->nextLabel() ?? (now()->month >= 8 ? now()->year.'-'.(now()->year + 1) : (now()->year - 1).'-'.now()->year);

        return view('years.index', compact('years', 'suggested'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'regex:/^\d{4}-\d{4}$/', 'unique:academic_years,label'],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        DB::transaction(function () use ($data) {
            $year = AcademicYear::create($data + ['is_current' => ! AcademicYear::exists()]);
            $start = $year->start_date;
            $end = $year->end_date;
            $mid = ($start && $end) ? $start->copy()->addDays((int) ($start->diffInDays($end) / 2)) : null;
            $year->semesters()->create(['number' => 1, 'start_date' => $start, 'end_date' => $mid, 'is_current' => ! Semester::exists()]);
            $year->semesters()->create(['number' => 2, 'start_date' => $mid?->copy()->addDay(), 'end_date' => $end]);
        });

        return back()->with('success', __('app.years.created'));
    }

    public function destroy(AcademicYear $year)
    {
        try {
            $year->delete();
        } catch (QueryException) {
            return back()->with('error', __('app.cannot_delete_used'));
        }

        return back()->with('success', __('app.deleted'));
    }

    public function updateSemester(Request $request, Semester $semester)
    {
        $semester->update($request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]));

        return back()->with('success', __('app.saved'));
    }

    public function setCurrent(Semester $semester)
    {
        $semester->makeCurrent();

        return back()->with('success', __('app.years.now_current'));
    }
}
