<?php

namespace App\Support;

class UploadMimeRules
{
    public static function mimes(string $group): string
    {
        $mimes = config("upload_mimes.{$group}", []);

        return implode(',', is_array($mimes) ? $mimes : []);
    }

    public static function message(string $label, string $group): string
    {
        return 'The ' . $label . ' must be a file of type: ' . self::mimes($group) . '.';
    }
}
