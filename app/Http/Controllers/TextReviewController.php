<?php

namespace App\Http\Controllers;

use App\Contracts\LogbookRepository;
use App\Support\TextReview;
use Illuminate\Http\Request;

final class TextReviewController extends Controller
{
    public function __invoke(Request $request, string $project, string $key, LogbookRepository $records)
    {
        $actor = session('actor');
        abort_unless($actor['role'] === 'supervisor', 403);
        $record = $records->get($project, $actor);

        if (preg_match('/^proposal-([1-9]|1[0-2])$/D', $key, $m)) {
            $text = $record['sections'][$m[1]] ?? '';
        } elseif (preg_match('/^photo-(\d+)$/D', $key, $m)) {
            $photo = $record['attachments'][13][$m[1]] ?? [];
            abort_unless($photo['is_photo'] ?? false, 404);
            $text = $photo['caption'] ?? '';
        } else {
            abort_unless(str_starts_with($key, 'report-'), 404);
            $section = substr($key, 7);
            $sections = config('report.front') + config('report.end');
            foreach (config('report.chapters') as $chapter) $sections += $chapter['sections'];
            abort_unless(isset($sections[$section]) && !in_array($section, ['cover','supervisor-declaration'], true), 404);
            $text = $record['report']['content'][$section] ?? '';
        }

        $data = $request->validate([
            'revision'=>'required|string', 'notes'=>'present|array|max:200',
            'notes.*'=>'required|array:id,start,quote,comment',
            'notes.*.id'=>'required|uuid|distinct', 'notes.*.start'=>'required|integer|min:0',
            'notes.*.quote'=>'required|string', 'notes.*.comment'=>'required|string|max:4000',
        ]);
        $text = TextReview::normalize($text);
        abort_unless(TextReview::revision($text, $record['reviews'][$key] ?? []) === $data['revision'], 409);
        $notes = array_values($data['notes']);
        usort($notes, fn($a,$b) => $a['start'] <=> $b['start']);
        $end = 0;
        foreach ($notes as $note) {
            abort_unless($note['start'] >= $end && TextReview::matches($text, $note['start'], $note['quote']), 422);
            $end = $note['start'] + strlen(mb_convert_encoding($note['quote'], 'UTF-16LE', 'UTF-8')) / 2;
        }
        $record['reviews'][$key] = $notes;
        $records->save($project, $actor, $record);
        return response()->json(['revision'=>TextReview::revision($text, $notes), 'notes'=>$notes]);
    }
}
