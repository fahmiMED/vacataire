@extends('layouts.app')
@section('title', __('app.courses.title'))
@section('content')
<x-page-header :title="$course->exists ? __('app.edit').' : '.$course->label : __('app.courses.new')" icon="bi-journal-bookmark" step="6">
    <a href="{{ route('courses.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left-short"></i> {{ __('app.back') }}</a>
</x-page-header>
<x-help key="courses" />
<div class="card" style="max-width: 860px">
    <div class="card-body">
        <form method="POST" action="{{ $course->exists ? route('courses.update', $course) : route('courses.store') }}">
            @csrf @if ($course->exists) @method('PUT') @endif
            <div class="row">
                <x-select name="program_id" :label="__('app.groups.program')" :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" :value="$course->program_id" required placeholder="—" col="col-md-6 mb-3" />
                <x-select name="level" :label="__('app.groups.level')" :options="__('app.levels')" :value="$course->level" required col="col-md-3 mb-3" />
                <x-select name="semester_number" :label="__('app.semester')" :options="[1 => __('app.semester').' 1', 2 => __('app.semester').' 2']" :value="$course->semester_number ?? 1" required col="col-md-3 mb-3" />
                <x-input name="code" :label="__('app.code')" :value="$course->code" required col="col-md-3 mb-3" placeholder="CPT101" dir="ltr" />
                <x-input name="hours" type="number" :label="__('app.courses.hours')" :value="$course->hours" required min="1" col="col-md-3 mb-3" />
            </div>
            <x-input name="name_fr" :label="__('app.name_fr')" :value="$course->name_fr" required />
            <x-input name="name_ar" :label="__('app.name_ar')" :value="$course->name_ar" dir="rtl" />
            <x-input name="name_en" :label="__('app.name_en')" :value="$course->name_en" dir="ltr" />
            <div id="followUpBox">
                <x-select name="follow_up_course_id" :label="__('app.courses.follow_up')" :options="$followUps->mapWithKeys(fn ($c) => [$c->id => $c->program->code.' '.$c->level.' · '.$c->label])" :value="$course->follow_up_course_id" placeholder="—" :help="__('app.help.courses.2')" />
            </div>
            <button class="btn btn-primary"><i class="bi bi-save"></i> {{ __('app.save') }}</button>
        </form>
    </div>
</div>
@push('scripts')
<script>
    const sem = document.getElementById('f-semester_number'), box = document.getElementById('followUpBox');
    const toggle = () => box.style.display = sem.value === '2' ? 'none' : '';
    sem.addEventListener('change', toggle); toggle();
</script>
@endpush
@endsection
