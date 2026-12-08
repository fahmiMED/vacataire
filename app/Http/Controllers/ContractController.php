<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Contract;
use App\Models\Semester;
use App\Models\Teacher;
use App\Services\ContractService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class ContractController extends Controller
{
    public function __construct(private ContractService $service) {}

    /** Archives + contrats à générer pour le semestre choisi. */
    public function index(Request $request)
    {
        $semesters = Semester::forSelect();
        $semester = $this->selectedSemester($request);

        $contracts = Contract::with(['teacher', 'semester.academicYear'])
            ->when($request->filled('academic_year_id'), fn ($q) => $q->whereHas('semester', fn ($s) => $s->where('academic_year_id', $request->integer('academic_year_id'))))
            ->when($request->filled('filter_semester_id'), fn ($q) => $q->where('semester_id', $request->integer('filter_semester_id')))
            ->when($request->filled('teacher_id'), fn ($q) => $q->where('teacher_id', $request->integer('teacher_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('number', 'like', '%'.$request->input('q').'%'))
            ->latest('issued_on')->latest('id')->paginate(25)->withQueryString();

        $eligible = collect();
        if ($semester) {
            $withContract = Contract::where('semester_id', $semester->id)->where('status', '!=', 'cancelled')->pluck('teacher_id');
            $eligible = Teacher::whereIn('id', Assignment::where('semester_id', $semester->id)->where('status', 'confirmed')->pluck('teacher_id'))
                ->whereNotIn('id', $withContract)->orderBy('last_name')->get();
        }

        return view('contracts.index', [
            'contracts' => $contracts, 'semesters' => $semesters, 'semester' => $semester, 'eligible' => $eligible,
            'years' => AcademicYear::orderByDesc('label')->get(), 'teachers' => Teacher::orderBy('last_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'semester_id' => 'required|exists:semesters,id',
            'language' => ['required', Rule::in(SetLocale::LOCALES)],
        ]);
        try {
            $contract = $this->service->generate(Teacher::findOrFail($data['teacher_id']), Semester::findOrFail($data['semester_id']), $data['language'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('contracts.show', $contract)->with('success', __('app.contracts.generated', ['number' => $contract->number]));
    }

    public function generateMissing(Request $request)
    {
        $data = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'language' => ['required', Rule::in(SetLocale::LOCALES)],
        ]);
        $semester = Semester::findOrFail($data['semester_id']);
        $withContract = Contract::where('semester_id', $semester->id)->where('status', '!=', 'cancelled')->pluck('teacher_id');
        $teachers = Teacher::whereIn('id', Assignment::where('semester_id', $semester->id)->where('status', 'confirmed')->pluck('teacher_id'))
            ->whereNotIn('id', $withContract)->get();

        $count = 0;
        foreach ($teachers as $teacher) {
            $this->service->generate($teacher, $semester, $data['language'], $request->user()->id);
            $count++;
        }

        return back()->with('success', __('app.contracts.generated_n', ['count' => $count]));
    }

    public function show(Contract $contract)
    {
        $contract->load(['teacher', 'semester.academicYear', 'creator']);
        $others = Contract::where('teacher_id', $contract->teacher_id)->where('id', '!=', $contract->id)
            ->with('semester.academicYear')->latest('issued_on')->get();

        return view('contracts.show', compact('contract', 'others'));
    }

    /** Document imprimable, dans la langue du contrat (ou ?lang=). */
    public function print(Request $request, Contract $contract)
    {
        $lang = in_array($request->input('lang'), SetLocale::LOCALES, true) ? $request->input('lang') : $contract->language;
        $uiLocale = app()->getLocale();
        app()->setLocale($lang);
        $html = view('contracts.print', ['contract' => $contract, 'lang' => $lang])->render();
        app()->setLocale($uiLocale);

        return response($html);
    }

    public function sign(Request $request, Contract $contract)
    {
        $data = $request->validate([
            'signed_on' => 'required|date',
            'signed_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        if ($request->hasFile('signed_file')) {
            if ($contract->signed_file) {
                Storage::disk('local')->delete($contract->signed_file);
            }
            $data['signed_file'] = $request->file('signed_file')->store('contracts', 'local');
        }
        $contract->update($data + ['status' => 'signed']);

        return back()->with('success', __('app.saved'));
    }

    public function cancel(Contract $contract)
    {
        $contract->update(['status' => 'cancelled']);

        return back()->with('success', __('app.saved'));
    }

    public function scan(Contract $contract)
    {
        abort_unless($contract->signed_file && Storage::disk('local')->exists($contract->signed_file), 404);

        return Storage::disk('local')->response($contract->signed_file, str_replace('/', '-', $contract->number).'.'.pathinfo($contract->signed_file, PATHINFO_EXTENSION));
    }
}
