@php
    $s = $contract->snapshot;
    $rtl = $lang === 'ar';
    $t = $s['teacher'];
    $pick = fn ($arr) => is_array($arr) ? ($arr[$lang] ?? null ?: ($arr['fr'] ?? '')) : $arr;
    $institution = $s['institution'][$lang] ?: $s['institution']['fr'];
    $logo = $s['institution']['logo_path'] ? asset($s['institution']['logo_path']) : asset('images/logo-placeholder.svg');
    $fmt = fn ($n) => new \Illuminate\Support\HtmlString('<bdi dir="ltr">'.number_format((float) $n, 0, ',', ' ').'</bdi>');
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '…';
    $name = trim(($t['title'] ? $t['title'].' ' : '').$t['first_name'].' '.mb_strtoupper($t['last_name']));
    $idText = $t['id_number'] ? __('app.contract_doc.id_label', ['id' => $t['id_number']]) : '';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $contract->number }}</title>
    <style>
        @font-face{font-family:'Cairo';font-weight:400;src:url('{{ asset('vendor/cairo/cairo-arabic-400-normal.woff2') }}') format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+FB50-FDFF,U+FE70-FEFC}
        @font-face{font-family:'Cairo';font-weight:700;src:url('{{ asset('vendor/cairo/cairo-arabic-700-normal.woff2') }}') format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+FB50-FDFF,U+FE70-FEFC}
        @page{size:A4;margin:16mm 15mm}
        *{box-sizing:border-box}
        body{font-family:{{ $rtl ? "'Cairo'," : '' }}'Times New Roman',Georgia,serif;font-size:11.5pt;color:#111;margin:0;background:#eef1f5;line-height:1.5}
        .sheet{background:#fff;max-width:210mm;margin:16px auto;padding:16mm 15mm;box-shadow:0 2px 12px rgba(0,0,0,.08)}
        .head{display:flex;align-items:center;gap:14px;border-bottom:3px double #0e3a5b;padding-bottom:10px;margin-bottom:14px}
        .head img{height:70px;width:70px;object-fit:contain}
        .head .inst{font-weight:700;font-size:13pt;color:#0e3a5b}
        .head .sub{font-size:9.5pt;color:#555}
        .meta{font-size:9.5pt;color:#333;text-align:{{ $rtl ? 'left' : 'right' }};margin-inline-start:auto;white-space:nowrap}
        h1{text-align:center;font-size:15pt;letter-spacing:.04em;margin:14px 0 4px;color:#0e3a5b}
        .subtitle{text-align:center;font-size:10.5pt;margin-bottom:14px}
        h2{font-size:11.5pt;margin:14px 0 4px;color:#0e3a5b}
        p{margin:4px 0;text-align:justify}
        table{width:100%;border-collapse:collapse;margin:6px 0;font-size:10pt}
        th,td{border:1px solid #9aa7b4;padding:5px 6px;text-align:start}
        th{background:#eef3f8}
        td.num,th.num{text-align:end;white-space:nowrap}
        tfoot td{font-weight:700;background:#f7f9fb}
        .sign{display:flex;justify-content:space-between;margin-top:30px;gap:40px}
        .sign div{flex:1;text-align:center;min-height:110px}
        .sign .lbl{font-weight:700}
        .small{font-size:9pt;color:#555}
        .toolbar{position:sticky;top:0;background:#0e3a5b;color:#fff;padding:8px 14px;display:flex;gap:10px;align-items:center;font-family:system-ui,sans-serif;font-size:13px}
        .toolbar button,.toolbar a{background:#c49a3a;color:#fff;border:0;border-radius:6px;padding:6px 12px;cursor:pointer;text-decoration:none;font-size:13px}
        .watermark{position:fixed;top:40%;left:0;right:0;text-align:center;font-size:80pt;color:rgba(200,0,0,.12);transform:rotate(-25deg);pointer-events:none;font-family:sans-serif;font-weight:700}
        @media print{body{background:#fff}.sheet{box-shadow:none;margin:0;padding:0;max-width:none}.toolbar{display:none}}
    </style>
</head>
<body>
@unless (request('embed'))
<div class="toolbar">
    <strong>{{ $contract->number }}</strong>
    <span style="margin-inline-start:auto"></span>
    @foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $k => $v)
        <a href="?lang={{ $k }}" style="{{ $k === $lang ? 'background:#fff;color:#0e3a5b' : '' }}">{{ $v }}</a>
    @endforeach
    <button onclick="window.print()">🖨 {{ __('app.print') }}</button>
</div>
@endunless
@if ($contract->status === 'cancelled')<div class="watermark">{{ mb_strtoupper(__('app.contracts.statuses.cancelled')) }}</div>@endif
<div class="sheet">
    <div class="head">
        <img src="{{ $logo }}" alt="logo">
        <div>
            <div class="inst">{{ $institution }}</div>
            <div class="sub">{{ $s['institution']['city'] }}</div>
        </div>
        <div class="meta">
            <div><strong>{{ __('app.contracts.number') }} :</strong> <span dir="ltr">{{ $contract->number }}</span></div>
            <div>{{ __('app.academic_year') }} : {{ $s['academic_year'] }}</div>
            <div>{{ __('app.semester') }} : {{ $s['semester_number'] }}</div>
        </div>
    </div>

    <h1>{{ __('app.contract_doc.title') }}</h1>
    <div class="subtitle">{{ __('app.academic_year') }} {{ $s['academic_year'] }} — {{ __('app.semester') }} {{ $s['semester_number'] }}</div>

    <p>{{ __('app.contract_doc.between') }}</p>
    <p>{{ __('app.contract_doc.party1', ['institution' => $institution, 'signatory' => $s['institution']['signatory_name'] ?: '……………………', 'signatory_title' => $s['institution']['signatory_title']]) }}</p>
    <p>{{ __('app.contract_doc.party2', ['name' => $name, 'matricule' => $t['matricule'], 'id' => $idText]) }}</p>
    <p class="small">
        @if ($t['highest_degree']){{ __('app.teachers.degree') }} : {{ $t['highest_degree'] }} · @endif
        @if ($t['speciality']){{ __('app.teachers.speciality') }} : {{ $t['speciality'] }} · @endif
        @if ($t['phone']){{ __('app.teachers.phone') }} : <span dir="ltr">{{ $t['phone'] }}</span>@endif
    </p>
    <p>{{ __('app.contract_doc.agreed') }}</p>

    <h2>{{ __('app.contract_doc.art1_title') }}</h2>
    <p>{{ __('app.contract_doc.art1', ['semester' => $s['semester_number'], 'year' => $s['academic_year']]) }}</p>

    <h2>{{ __('app.contract_doc.art2_title') }}</h2>
    <table>
        <thead><tr>
            <th>#</th><th>{{ __('app.assignments.department') }}</th><th>{{ __('app.assignments.group') }}</th><th>{{ __('app.assignments.course') }}</th>
            <th class="num">{{ __('app.assignments.hours') }}</th><th class="num">{{ __('app.assignments.rate') }}</th><th class="num">{{ __('app.assignments.amount') }}</th>
        </tr></thead>
        <tbody>
        @foreach ($s['lines'] as $i => $l)
            <tr>
                <td>{{ $i + 1 }}</td><td>{{ $pick($l['department']) }}</td><td dir="ltr" style="text-align:start">{{ $l['group'] }}</td>
                <td>{{ $l['course_code'] }} – {{ $pick($l['course']) }}</td>
                <td class="num">{{ $l['hours'] }}</td><td class="num">{{ $fmt($l['hourly_rate']) }}</td><td class="num">{{ $fmt($l['amount']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="4">{{ __('app.total') }}</td><td class="num">{{ $contract->total_hours }}</td><td></td><td class="num"><bdi dir="ltr">{{ number_format((float) $contract->total_amount, 0, ',', ' ') }} {{ $contract->currency }}</bdi></td></tr></tfoot>
    </table>

    <h2>{{ __('app.contract_doc.art3_title') }}</h2>
    <p>{{ __('app.contract_doc.art3', ['amount' => "\u{2066}".number_format((float) $contract->total_amount, 0, ',', ' ')."\u{2069}", 'currency' => $contract->currency, 'hours' => $contract->total_hours]) }}
        @if ($t['bank_name'] || $t['bank_account'])({{ __('app.teachers.bank_name') }} : {{ $t['bank_name'] }} — <span dir="ltr">{{ $t['bank_account'] }}</span>)@endif</p>

    <h2>{{ __('app.contract_doc.art4_title') }}</h2>
    <p>{{ __('app.contract_doc.art4') }}</p>

    <h2>{{ __('app.contract_doc.art5_title') }}</h2>
    <p>{{ __('app.contract_doc.art5', ['start' => $date($contract->start_date), 'end' => $date($contract->end_date)]) }}</p>

    <p style="margin-top:16px">{{ __('app.contract_doc.done_at', ['city' => $s['institution']['city'], 'date' => $contract->issued_on->format('d/m/Y')]) }}</p>

    <div class="sign">
        <div><div class="lbl">{{ __('app.contract_doc.sign_teacher') }}</div><div class="small">{{ __('app.contract_doc.read_approved') }}</div><div style="margin-top:50px">{{ $name }}</div></div>
        <div><div class="lbl">{{ __('app.contract_doc.sign_institution') }}</div><div class="small">{{ $s['institution']['signatory_title'] }}</div><div style="margin-top:50px">{{ $s['institution']['signatory_name'] }}</div></div>
    </div>
</div>
</body>
</html>
