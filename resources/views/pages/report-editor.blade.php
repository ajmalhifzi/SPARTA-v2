@extends('layouts.app')
@section('content')
<div class="page-heading"><div><a class="report-back no-print" href="{{ route('report.index',['project'=>$project]) }}"><x-icon name="arrow-left"/>Laporan</a><h1>{{ $chapterTitle }}</h1><p>{{ $chapter==='front' ? 'Bahagian sebelum BAB 1.' : ($chapter==='end' ? 'Bahagian selepas BAB 5.' : 'Pilih bahagian untuk menulis kandungannya secara berasingan.') }}</p></div><div class="heading-actions no-print"><a class="button" href="{{ route('report.print',['project'=>$project]) }}"><x-icon name="printer"/>Lihat versi cetak</a></div></div>
@include('partials.context')
@php($written=$record['report']['content']??[])
<div class="report-workspace">
    <nav class="report-index no-print" aria-label="Bahagian {{ $chapterTitle }}"><h2>Bahagian</h2>@foreach($sections as $key=>$label)<a class="report-index-link {{ $section===$key?'active':'' }} {{ substr_count($key,'.')===2?'is-child':'' }}" href="{{ route('report.chapter',['project'=>$project,'chapter'=>$chapter,'section'=>$key]) }}" @if($section===$key) aria-current="page" @endif><span class="report-index-number">{{ preg_match('/^\d/',$key) ? $key : str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span>{{ $label }}</span>@if(trim($written[$key]??'')!=='')<x-icon name="check" aria-label="Telah diisi"/>@endif</a>@endforeach</nav>
    <section class="document report-editor" aria-labelledby="report-section-title"><div class="document-bar"><div class="report-editor-title"><span class="report-editor-number">{{ preg_match('/^\d/',$section) ? $section : str_pad(array_search($section,array_keys($sections),true)+1,2,'0',STR_PAD_LEFT) }}</span><h2 id="report-section-title">{{ $sections[$section] }}</h2></div><span class="badge">{{ $section==='cover' ? 'Daripada profil' : ($section==='supervisor-declaration' ? 'Penyelia' : 'Draf laporan') }}</span></div>
        <div class="document-body">
        @if($section==='cover')
            <p class="report-editor-intro">Maklumat yang tersedia diambil daripada Maklumat Pelajar. Templat asal turut menunjukkan ruang ahli kumpulan dan tahun; butiran tambahan itu belum direkodkan dalam pratonton ini.</p>
            <dl class="report-cover-details"><div><dt>Tajuk Projek</dt><dd>{{ $record['project']['project_title'] ?: 'Belum diisi' }}</dd></div><div><dt>Nama Pelajar</dt><dd>{{ $record['student']['full_name'] ?: 'Belum diisi' }}</dd></div><div><dt>Nama Program</dt><dd>{{ $record['student']['programme'] ?: 'Belum diisi' }}</dd></div></dl>
            <a class="button text no-print" href="{{ route('document',['project'=>$project,'page'=>'profile']) }}">Kemaskini di Maklumat Pelajar<x-icon name="arrow-up-right"/></a>
        @else
            @php($readonly=session('actor.role')!==($section==='supervisor-declaration'?'supervisor':'student'))
            @if($section==='supervisor-declaration')<p class="report-editor-intro">Teks ini diisi oleh penyelia projek. Kaedah pengesahan atau tandatangan digital belum ditetapkan.</p>@endif
            <form method="post" enctype="multipart/form-data" action="{{ route('report.chapter.save',['project'=>$project,'chapter'=>$chapter]) }}" x-data="draftForm" @input="dirty=true" @submit="submit()">@csrf<input type="hidden" name="section" value="{{ $section }}">@if($section === 'supervisor-declaration')
                    <x-field name="content" label="Kandungan {{ $sections[$section] }}" type="textarea" :rows="15" :value="$written[$section]??''" :readonly="$readonly"/>
                @else
                    <x-review-field :record="$record" :project="$project" :review-key="'report-'.$section" label="Kandungan {{ $sections[$section] }}" :rows="15" :value="$written[$section]??''" :readonly="$readonly"/>
                @endif
                @if(!empty($record['report']['images'][$section]))<div class="report-figures"><h3>Gambar dalam bahagian ini</h3><div class="report-figure-grid">@foreach($record['report']['images'][$section] as $index=>$image)<figure><img src="{{ route('report.image',['project'=>$project,'chapter'=>$chapter,'section'=>$section,'index'=>$index]) }}" alt="{{ $image['name'] }}"><figcaption>{{ $image['name'] }}</figcaption></figure>@endforeach</div></div>@endif
                @unless($readonly)<div class="field report-image-upload no-print"><label for="report-images">Tambah gambar atau rajah</label><input id="report-images" type="file" name="images[]" accept=".jpg,.jpeg,.png" multiple><p class="field-hint">JPG, JPEG atau PNG, sehingga 10 MB setiap gambar. Gambar disimpan bersama teks bahagian ini.</p></div><div class="report-save no-print"><span class="save-status">Simpan bahagian ini sebelum membuka tajuk lain.</span><button class="button primary" type="submit"><x-icon name="device-floppy"/>Simpan bahagian</button></div>@endunless</form>
        @endif
        </div>
    </section>
</div>
@endsection
