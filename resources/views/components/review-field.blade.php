@props(['name'=>'content','label','value'=>'','rows'=>10,'reviewKey','project','record','readonly'])
@php
    $notes = $record['reviews'][$reviewKey] ?? [];
    $revision = \App\Support\TextReview::revision($value, $notes);
    $options = ['key'=>$reviewKey, 'notes'=>$notes, 'revision'=>$revision,
        'reviewer'=>session('actor.role')==='supervisor',
        'url'=>route('text-review',['project'=>$project,'key'=>$reviewKey]),
        'oldState'=>old('review_state', [])[$reviewKey] ?? null];
@endphp
<div class="review-field" data-review="{{ json_encode($options) }}">
    <x-field :name="$name" :label="$label" type="textarea" :rows="$rows" :value="$value" :readonly="$readonly"/>
</div>
