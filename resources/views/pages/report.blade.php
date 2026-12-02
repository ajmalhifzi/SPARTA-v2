@extends('layouts.app')
@section('content')
<div class="page-heading"><div><h1>Laporan Projek</h1><p>Susun laporan mengikut templat: bahagian permulaan, BAB 1–3 untuk PTA 1, kemudian BAB 4–5 untuk PTA 2.</p></div><div class="heading-actions no-print"><a class="button" href="{{ route('report.print',['project'=>$project]) }}"><x-icon name="printer"/>Lihat versi cetak</a></div></div>
@include('partials.context')
@php($written=$record['report']['content']??[])
<div class="report-overview">
    <section class="report-phase" aria-labelledby="report-pta-1"><div class="report-phase-heading"><h2 id="report-pta-1">PTA 1</h2><p>Bahagian permulaan dan tiga bab pertama</p></div>
        <a class="report-row" href="{{ route('report.chapter',['project'=>$project,'chapter'=>'front']) }}"><span class="report-row-number">A</span><span class="report-row-text"><strong>Permulaan laporan</strong><small>Muka dalam · pengakuan · penghargaan · abstrak · senarai</small></span><span class="report-row-count">{{ count(array_filter(config('report.front'),fn($label,$key)=>$key!=='cover' && trim($written[$key]??'')!=='',ARRAY_FILTER_USE_BOTH)) }} / 7</span><x-icon name="arrow-right"/></a>
        @foreach([1,2,3] as $number)@php($chapter=config('report.chapters.'.$number))<a class="report-row" href="{{ route('report.chapter',['project'=>$project,'chapter'=>'chapter-'.$number]) }}"><span class="report-row-number">{{ str_pad($number,2,'0',STR_PAD_LEFT) }}</span><span class="report-row-text"><strong>{{ $chapter['title'] }}</strong><small>BAB {{ $number }} · {{ count($chapter['sections']) }} bahagian</small></span><span class="report-row-count">{{ count(array_filter(array_keys($chapter['sections']),fn($key)=>trim($written[$key]??'')!=='')) }} / {{ count($chapter['sections']) }}</span><x-icon name="arrow-right"/></a>@endforeach
    </section>
    <section class="report-phase" aria-labelledby="report-pta-2"><div class="report-phase-heading"><h2 id="report-pta-2">PTA 2</h2><p>Dapatan, perbincangan dan bahagian akhir</p></div>
        @foreach([4,5] as $number)@php($chapter=config('report.chapters.'.$number))<a class="report-row" href="{{ route('report.chapter',['project'=>$project,'chapter'=>'chapter-'.$number]) }}"><span class="report-row-number">{{ str_pad($number,2,'0',STR_PAD_LEFT) }}</span><span class="report-row-text"><strong>{{ $chapter['title'] }}</strong><small>BAB {{ $number }} · {{ count($chapter['sections']) }} bahagian</small></span><span class="report-row-count">{{ count(array_filter(array_keys($chapter['sections']),fn($key)=>trim($written[$key]??'')!=='')) }} / {{ count($chapter['sections']) }}</span><x-icon name="arrow-right"/></a>@endforeach
        <a class="report-row" href="{{ route('report.chapter',['project'=>$project,'chapter'=>'end']) }}"><span class="report-row-number">B</span><span class="report-row-text"><strong>Akhir laporan</strong><small>Rujukan · Lampiran</small></span><span class="report-row-count">{{ count(array_filter(array_keys(config('report.end')),fn($key)=>trim($written[$key]??'')!=='')) }} / 2</span><x-icon name="arrow-right"/></a>
    </section>
</div>
@endsection
