@extends('layouts.app')
@section('content')
@include('partials.heading',['description'=>'Catatan perbincangan, aktiviti dan tindakan untuk perjumpaan akan datang.'])
@include('partials.context')
@if(!$meeting)<div class="document empty-state"><x-icon name="notes"/><h2>Tiada rekod perjumpaan</h2><p>{{ session('actor.role') === 'student' ? 'Pilih Tambah Rekod untuk memulakan rekod perjumpaan pertama.' : 'Rekod perjumpaan akan dipaparkan selepas pelajar menambahnya.' }}</p><a class="button" href="{{ route($phase===2?'pta2.document':'pta1.document',['project'=>$project,'page'=>'schedule']) }}">Buka jadual<x-icon name="arrow-right"/></a></div>
@else
@php
$locked=!empty($meeting['approvals']['supervisor']);
$readonly=session('actor.role')!=='student' || $locked;
$now=now('Asia/Kuala_Lumpur');
$date=$meeting['meeting_date'] ?: $now->toDateString();
@endphp
@if($locked)<div class="notice success" role="status"><p>{{ !empty($meeting['approvals']['supervisor']) ? 'Diluluskan oleh pelajar dan penyelia.' : 'Diluluskan oleh pelajar. Menunggu kelulusan penyelia.' }} Rekod ini dikunci.</p></div>@elseif(!empty($meeting['approvals']['student']))<div class="notice" role="status"><p>Menunggu kelulusan penyelia. Rekod masih boleh diedit. Jika kandungan diubah, pelajar perlu meluluskannya semula.</p></div>@endif
<form id="meeting-draft" class="document" method="post" action="{{ route($phase===2?'pta2.document.save':'pta1.document.save',['project'=>$project,'page'=>$page]) }}" x-data="draftForm" @input="dirty=true" @change="if ($event.target.name === 'meeting_date' && $event.target.value) { $el.elements.day_label.value = new Intl.DateTimeFormat('ms-MY', { weekday: 'long', timeZone: 'Asia/Kuala_Lumpur' }).format(new Date($event.target.value + 'T12:00:00+08:00')); }" @submit="if ($event.submitter?.value === 'approve' && !window.confirm('Luluskan rekod ini? Perubahan semasa akan disimpan untuk semakan penyelia. Rekod masih boleh diedit sehingga penyelia meluluskannya.')) { $event.preventDefault(); } else { submit(); }">@csrf<input type="hidden" name="meeting" value="{{ $meetingId }}"><div class="document-bar"><h2>Perjumpaan {{ str_pad($meetingId,2,'0',STR_PAD_LEFT) }}</h2><a class="button text no-print" href="{{ route($phase===2?'pta2.document':'pta1.document',['project'=>$project,'page'=>'schedule']) }}">Lihat jadual<x-icon name="arrow-up-right"/></a></div><div class="document-body">
<section class="form-section"><div class="form-grid three"><x-field name="meeting_date" label="Tarikh" type="date" :value="$date" :readonly="$readonly"/><x-field name="day_label" label="Hari" :value="$meeting['day_label'] ?: \Carbon\Carbon::parse($date)->locale('ms')->dayName" :readonly="$readonly"/><x-field name="meeting_time" label="Masa" type="time" :value="$meeting['meeting_time'] ?: $now->format('H:i')" :readonly="$readonly"/></div><div class="form-grid mt-6"><div class="field"><label for="assigned-supervisor">Nama Penyelia Projek</label><input id="assigned-supervisor" value="{{ $record['supervisor_name'] }}" readonly><p class="field-hint">Ditentukan oleh pentadbir.</p></div><div class="field"><label for="meeting-programme">Jabatan / Program</label><input id="meeting-programme" value="Teknologi Komputeran" readonly></div></div></section>
<section class="form-section"><x-field name="discussion_summary" label="Ringkasan Perbincangan / Aktiviti" type="textarea" :rows="6" :value="$meeting['discussion_summary']" :readonly="$readonly"/><div class="mt-6"><x-field name="next_action_plan" label="Pelan Tindakan Perbincangan Akan Datang" type="textarea" :rows="4" :value="$meeting['next_action_plan']" :readonly="$readonly"/></div></section>
<details class="disclosure no-print"><summary>Aktiviti pada jadual perjumpaan<x-icon name="chevron-down"/></summary><div class="document-body"><x-field name="activity" label="Aktiviti" :value="$meeting['activity']" :readonly="$readonly" hint="Medan ini dikongsi dengan Jadual Perjumpaan."/></div></details>
</div>@unless($readonly)<x-save-bar/>@endunless</form>
<section class="disclosure"><div class="document-bar"><h2>Kelulusan dan tandatangan</h2><span class="badge">{{ $locked ? 'Rekod dikunci' : (!empty($meeting['approvals']['student']) ? 'Menunggu penyelia' : 'Draf') }}</span></div>
<div class="document-body"><div class="signature-grid">
@foreach(['student'=>'Pelajar','supervisor'=>'Penyelia Projek (PP)'] as $role=>$label)
@php($approval=$meeting['approvals'][$role]??null)
<div class="signature-block"><h3>Tandatangan {{ $label }}</h3>
@if($approval)
<div class="signature-line meeting-signature"><span>{{ \App\Support\SignatureName::from($approval['name']) }}</span></div>
<p>{{ $approval['name'] }}</p><p>Diluluskan pada {{ \Carbon\Carbon::parse($approval['approved_at'])->timezone('Asia/Kuala_Lumpur')->format('d.m.Y, H:i') }} (MYT)</p>
@else
<div class="signature-line">Belum diluluskan</div>
@if(session('actor.role')===$role)
@if($role==='student')
<p>Simpan draf untuk disemak oleh penyelia. Kelulusan akan menyimpan perubahan semasa. Rekod dikunci selepas penyelia meluluskannya.</p>
<button class="button primary no-print mt-4" type="submit" form="meeting-draft" name="action" value="approve">Luluskan sebagai pelajar</button>
@elseif(!empty($meeting['approvals']['student']))
<form method="post" action="{{ route($phase===2?'pta2.document.save':'pta1.document.save',['project'=>$project,'page'=>'meeting']) }}" onsubmit="return window.confirm('Luluskan rekod ini sebagai penyelia? Tandatangan anda akan direkodkan dan rekod tidak boleh diedit lagi.');">@csrf<input type="hidden" name="meeting" value="{{ $meetingId }}"><input type="hidden" name="action" value="approve"><button class="button primary no-print mt-4" type="submit">Luluskan sebagai penyelia</button></form>
@else<p>Draf boleh disemak sekarang. Pelajar perlu meluluskan rekod sebelum penyelia menandatangani.</p>
@endif
@else<p>{{ $role==='student' ? 'Menunggu kelulusan pelajar.' : 'Hanya penyelia yang ditetapkan boleh meluluskan rekod ini.' }}</p>
@endif
@endif
</div>
@endforeach
</div></div></section>
@endif
@endsection
