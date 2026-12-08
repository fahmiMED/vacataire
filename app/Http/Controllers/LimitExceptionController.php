<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\LimitException;
use App\Models\Setting;
use App\Models\Teacher;
use Illuminate\Http\Request;

class LimitExceptionController extends Controller
{
    public function index()
    {
        return view('exceptions.index', [
            'exceptions' => LimitException::with(['teacher', 'academicYear', 'approver'])->latest()->get(),
            'teachers' => Teacher::orderBy('last_name')->get(),
            'years' => AcademicYear::orderByDesc('label')->get(),
            'default' => (int) Setting::get('default_max_groups', 3),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'max_groups' => 'required|integer|min:1|max:20',
            'reason' => 'required|string|max:2000',
        ]);
        LimitException::updateOrCreate(
            ['teacher_id' => $data['teacher_id'], 'academic_year_id' => $data['academic_year_id']],
            ['max_groups' => $data['max_groups'], 'reason' => $data['reason'], 'approved_by' => $request->user()->id]
        );

        return back()->with('success', __('app.saved'));
    }

    public function destroy(LimitException $exception)
    {
        $exception->delete();

        return back()->with('success', __('app.deleted'));
    }
}
