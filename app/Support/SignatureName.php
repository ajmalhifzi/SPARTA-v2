<?php

namespace App\Support;

final class SignatureName
{
    public static function from(string $name): string
    {
        $plain=preg_replace('/^(?:(?:Pn|Puan|En|Encik|Dr|Prof|Tuan)\.?\s+)+/iu','',trim($name));
        $parts=preg_split('/\s+/u',$plain);
        return isset($parts[1]) && in_array(mb_strtolower($parts[0]), ['nur','muhammad','mohammad','ahmad'], true)
            ? $parts[1] : $parts[0];
    }
}
