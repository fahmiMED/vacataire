@extends('layouts.app')
@section('title', __('app.assignments.title'))
@section('content')
@php $exceptionNeeded = $errors->has('grant_exception') || old('grant_exception'); @endphp
<x-page-header :title="$assignment->exists ? __('app.edit') : __('app.assignments.new')" icon="bi-link-45deg" step="8">
    <a href="{{ route('assignments.index', ['semester_id' => $semester?->id]) }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
    @if ($assignment->exists)<x-delete-button :action="route('assignments.destroy', $assignment)" :label="__('app.delete')" />@endif
</x-page-header>
<x-help key="assignment_form" />

@if (! $assignment->exists)
<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="$semester?->id" col="col-md-4" onchange="this.form.submit()" />
    </div>
</form>
@endif

<form method="POST" action="{{ $assignment->exists ? route('assignments.update', $assignment) : route('assignments.store') }}" id="assignForm">
    @csrf @if ($assignment->exists) @method('PUT') @endif
    <input type="hidden" name="semester_id" value="{{ $semester?->id }}">
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required"><span class="badge rounded-pill text-bg-primary">1</span> {{ __('app.assignments.teacher') }}</label>
                        <select name="teacher_id" id="teacher" class="form-select @error('teacher_id') is-invalid @enderror" required>
                            <option value="">—</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" @selected(old('teacher_id', $assignment->teacher_id) == $t->id)>{{ $t->full_name }} — {{ $t->speciality }} [{{ $t->departments->pluck('code')->join(', ') }}]</option>
                            @endforeach
                        </select>
                        <div id="loadInfo" class="form-text">{{ __('app.assignments.select_teacher') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required"><span class="badge rounded-pill text-bg-primary">2</span> {{ __('app.assignments.group') }}</label>
                        <select name="student_group_id" id="group" class="form-select @error('student_group_id') is-invalid @enderror" required>
                            <option value="">—</option>
                            @foreach ($groups->groupBy(fn ($g) => $g->program->department->name) as $dep => $gs)
                                <optgroup label="{{ $dep }}">
                                    @foreach ($gs as $g)<option value="{{ $g->id }}" @selected(old('student_group_id', $assignment->student_group_id) == $g->id)>{{ $g->label }} — {{ $g->program->name }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required"><span class="badge rounded-pill text-bg-primary">3</span> {{ __('app.assignments.course') }}</label>
                        <select name="course_id" id="course" class="form-select @error('course_id') is-invalid @enderror" required data-selected="{{ old('course_id', $assignment->course_id) }}">
                            <option value="">{{ __('app.assignments.choose_group_first') }}</option>
                        </select>
                    </div>
                    <div class="row">
                        <x-input name="hours" type="number" :label="__('app.assignments.hours')" :value="$assignment->hours" min="1" col="col-md-4 mb-3" :help="__('app.optional')" />
                        <x-input name="hourly_rate" type="number" step="0.01" :label="__('app.assignments.rate')" :value="$assignment->hourly_rate" col="col-md-4 mb-3" :help="__('app.optional')" />
                        <x-select name="status" :label="__('app.status')" :options="__('app.assignments.statuses')" :value="$assignment->status" required col="col-md-4 mb-3" />
                    </div>
                    <x-input name="notes" type="textarea" :label="__('app.notes')" :value="$assignment->notes" />
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3 {{ $exceptionNeeded ? 'border-danger' : '' }}" id="exceptionCard">
                <div class="card-header"><i class="bi bi-sliders"></i> {{ __('app.nav.exceptions') }}</div>
                <div class="card-body">
                    @error('grant_exception')<div class="alert alert-danger small py-2">{{ $message }}</div>@enderror
                    <div class="form-check mb-2">
                        <input type="hidden" name="grant_exception" value="0">
                        <input class="form-check-input" type="checkbox" name="grant_exception" value="1" id="grant" @checked($exceptionNeeded)>
                        <label class="form-check-label fw-semibold" for="grant">{{ __('app.assignments.grant_exception') }}</label>
                    </div>
                    <div id="exceptionFields" style="{{ $exceptionNeeded ? '' : 'display:none' }}">
                        <x-input name="new_limit" type="number" :label="__('app.assignments.new_limit')" min="1" max="20" />
                        <x-input name="exception_reason" type="textarea" :label="__('app.assignments.exception_reason')" />
                    </div>
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </div>
    </div>
</form>
@push('scripts')
<script>
    const courses = @json($coursesJson), groupKeys = @json($groupsJson);
    const groupSel = document.getElementById('group'), courseSel = document.getElementById('course');
    const teacherSel = document.getElementById('teacher'), info = document.getElementById('loadInfo');
    const placeholder = courseSel.options[0].text;

    function fillCourses() {
        const key = groupKeys[groupSel.value], wanted = courseSel.value || courseSel.dataset.selected;
        courseSel.innerHTML = '';
        courseSel.add(new Option(key ? '—' : placeholder, ''));
        courses.filter(c => c.key === key).forEach(c => {
            const o = new Option(c.label + ' (' + c.hours + ' {{ __('app.hours_unit') }})', c.id);
            if (String(c.id) === String(wanted)) o.selected = true;
            courseSel.add(o);
        });
    }
    async function showLoad() {
        if (!teacherSel.value) { info.textContent = @json(__('app.assignments.select_teacher')); return; }
        const params = new URLSearchParams({teacher_id: teacherSel.value, semester_id: '{{ $semester?->id }}', except: '{{ $assignment->id }}'});
        const r = await fetch('{{ route('assignments.load') }}?' + params, {headers: {Accept: 'application/json'}});
        if (!r.ok) return;
        const d = await r.json();
        const full = d.count >= d.max;
        info.innerHTML = '<span class="fw-semibold ' + (full ? 'text-danger' : 'text-success') + '">' + d.message + '</span>'
            + (d.groups.length ? ' <span class="text-muted">(' + d.groups.join(', ') + ')</span>' : '');
        document.getElementById('exceptionCard').classList.toggle('border-danger', full);
    }
    document.getElementById('grant').addEventListener('change', e => document.getElementById('exceptionFields').style.display = e.target.checked ? '' : 'none');
    groupSel.addEventListener('change', fillCourses);
    teacherSel.addEventListener('change', showLoad);
    fillCourses(); showLoad();
</script>
@endpush
@endsection
