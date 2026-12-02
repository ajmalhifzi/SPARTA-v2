<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class TextReview
{
    public static function normalize(?string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", $value ?? '');
    }

    public static function revision(string $text, array $notes): string
    {
        return hash('sha256', serialize([self::normalize($text), $notes]));
    }

    // Browser textarea selections count UTF-16 code units, including surrogate pairs.
    public static function matches(string $text, int $start, string $quote): bool
    {
        $bytes = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
        $needle = mb_convert_encoding($quote, 'UTF-16LE', 'UTF-8');
        return $start >= 0 && $start <= strlen($bytes) / 2 && $needle !== ''
            && substr($bytes, $start * 2, strlen($needle)) === $needle;
    }

    public static function studentEdit(Request $request, array &$record, string $key, ?string $before, ?string $after): string
    {
        $text = self::normalize($after);
        $notes = $record['reviews'][$key] ?? [];
        $state = $request->input('review_state', [])[$key] ?? null;
        if ($state === null) {
            if ($notes && self::normalize($before) !== $text) {
                throw ValidationException::withMessages(['content'=>'Muat semula halaman untuk mengedit teks yang mempunyai ulasan.']);
            }
            return $text;
        }
        $state = is_string($state) ? json_decode($state, true) : null;
        abort_unless(is_array($state) && is_array($state['positions'] ?? null), 422);
        abort_unless(($state['revision'] ?? null) === self::revision($before ?? '', $notes), 409, 'Teks atau ulasan berubah. Muat semula sebelum menyimpan.');
        $kept = [];
        foreach ($notes as $note) {
            $start = $state['positions'][$note['id']] ?? null;
            if (is_int($start) && self::matches($text, $start, $note['quote'])) {
                $note['start'] = $start;
                $kept[] = $note;
            }
        }
        $record['reviews'][$key] = $kept;
        return $text;
    }
}
