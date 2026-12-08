<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Semestre choisi dans la page (paramètre ?semester_id) ou semestre en cours. */
    protected function selectedSemester(Request $request): ?Semester
    {
        if ($request->filled('semester_id')) {
            return Semester::with('academicYear')->find($request->integer('semester_id'));
        }

        return Semester::current();
    }
}
