<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::withCount(['programs', 'teachers'])->orderBy('code')->get();

        return view('departments.index', compact('departments'));
    }

    public function create()
    {
        return view('departments.form', ['department' => new Department]);
    }

    public function store(Request $request)
    {
        Department::create($this->validated($request));

        return redirect()->route('departments.index')->with('success', __('app.saved'));
    }

    public function edit(Department $department)
    {
        return view('departments.form', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request, $department));

        return redirect()->route('departments.index')->with('success', __('app.saved'));
    }

    public function destroy(Department $department)
    {
        if ($department->programs()->exists()) {
            return back()->with('error', __('app.cannot_delete_used'));
        }
        try {
            $department->delete();
        } catch (QueryException) {
            return back()->with('error', __('app.cannot_delete_used'));
        }

        return back()->with('success', __('app.deleted'));
    }

    private function validated(Request $request, ?Department $department = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('departments')->ignore($department)],
            'name_fr' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'head_name' => 'nullable|string|max:255',
        ]);
        $data['code'] = mb_strtoupper($data['code']);

        return $data;
    }
}
