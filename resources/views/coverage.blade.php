@extends('layouts.app')
@section('title', __('app.coverage.title'))
@section('content')
<x-page-header :title="__('app.coverage.title')" icon="bi-grid-3x3-gap">
    @if ($total)<span class="badge fs-6 {{ $covered === $total ? 'text-bg-success' : 'text-bg-warning' }}">{{ __('app.coverage.covered', ['covered' => $covered, 'total' => $total]) }}</span>@endif
</x-page-header>
<x-help key="coverage" />
<form class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <x-select name="semester_id" :label="__('app.semester')" :options="$semesters->pluck('label', 'id')" :value="$semester?->id" col="col-md-3" onchange="this.form.submit()" />
        <x-select name="program_id" :label="__('app.groups.program')" :options="$programs->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" :value="$programId" col="col-md-5" onchange="this.form.submit()" />
        <x-select name="level" :label="__('app.groups.level')" :options="__('app.levels')" :value="$level" :placeholder="__('app.all')" col="col-md-2" onchange="this.form.submit()" />
    </div>
</form>
@forelse ($blocks as $b)
    <div class="card mb-3">
        <div class="card-header"><span class="badge text-bg-primary">{{ $b['level'] }}</span> {{ __('app.levels.'.$b['level']) }}</div>
        <div class="table-responsive">
            <table class="table table-bordered coverage-table mb-0">
                <thead><tr><th>{{ __('app.assignments.group') }}</th>@foreach ($b['courses'] as $c)<th title="{{ $c->name }}">{{ $c->code }}<div class="fw-normal text-muted small text-truncate" style="text-transform:none" style="max-width:150px">{{ $c->name }}</div></th>@endforeach</tr></thead>
                <tbody>
                @foreach ($b['groups'] as $g)
                    <tr>
                        <th class="text-nowrap">{{ $g->name }}</th>
                        @foreach ($b['courses'] as $c)
                            @php $a = $assignments->get($g->id.'-'.$c->id); @endphp
                            @if ($a)
                                <td class="taken"><a href="{{ auth()->user()->canEdit() ? route('assignments.edit', $a) : route('teachers.show', $a->teacher) }}" class="text-decoration-none text-dark">{{ $a->teacher->full_name }}</a>
                                    @if ($a->status === 'proposed')<span class="badge badge-soft badge-proposed">{{ __('app.assignments.statuses.proposed') }}</span>@endif</td>
                            @else
                                <td class="vacant">@if (auth()->user()->canEdit())<a href="{{ route('assignments.create', ['semester_id' => $semester->id, 'student_group_id' => $g->id, 'course_id' => $c->id]) }}"><i class="bi bi-plus-circle"></i> {{ __('app.coverage.vacant') }}</a>@else{{ __('app.coverage.vacant') }}@endif</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card"><div class="card-body text-muted">{{ __('app.no_data') }}</div></div>
@endforelse
@endsection
